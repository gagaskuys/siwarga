import json
import os
import queue
import sys
import threading
import time
from pathlib import Path


PROJECT_ROOT = Path(__file__).resolve().parents[1]
VENDOR_PYTHON = PROJECT_ROOT / "vendor" / "python"
if VENDOR_PYTHON.is_dir():
    sys.path.insert(0, str(VENDOR_PYTHON))
OPENH264_DIRECTORY = PROJECT_ROOT / "scripts" / "bin"
if OPENH264_DIRECTORY.is_dir():
    # OpenCV's Windows FFmpeg plugin loads this matching Cisco OpenH264 DLL dynamically.
    os.environ["PATH"] = str(OPENH264_DIRECTORY) + os.pathsep + os.environ.get("PATH", "")


def write_status(path, **data):
    target = Path(path)
    temporary = target.with_name(f"{target.name}.{os.getpid()}.{time.time_ns()}.tmp")
    temporary.write_text(json.dumps(data, ensure_ascii=False), encoding="utf-8")
    for _ in range(20):
        try:
            os.replace(temporary, target)
            return
        except PermissionError:
            time.sleep(0.025)
    try:
        temporary.unlink(missing_ok=True)
    except OSError:
        pass


def main(job_path):
    job = json.loads(Path(job_path).read_text(encoding="utf-8"))
    status_path = job["status"]
    output = Path(job["output"])
    output.parent.mkdir(parents=True, exist_ok=True)
    pid = os.getpid()
    started = time.time()
    write_status(status_path, state="starting", pid=pid, output=str(output), elapsed_seconds=0)

    log_file = open(job["log"], "a", encoding="utf-8", buffering=1)
    os.dup2(log_file.fileno(), 2)
    sys.stderr = log_file
    os.environ.setdefault("OPENCV_FFMPEG_CAPTURE_OPTIONS", "timeout;8000000")

    try:
        import cv2
    except Exception as error:
        message = "OpenCV belum terpasang. Jalankan: python -m pip install -r requirements-cctv.txt"
        write_status(status_path, state="error", pid=pid, output=str(output), elapsed_seconds=0, error=f"{message} ({error})")
        return 1

    capture = None
    writer = None
    reader_stop = threading.Event()
    try:
        capture = cv2.VideoCapture()
        options = [
            cv2.CAP_PROP_OPEN_TIMEOUT_MSEC, 8000,
            cv2.CAP_PROP_READ_TIMEOUT_MSEC, 8000,
        ]
        capture.open(job["url"], cv2.CAP_FFMPEG, options)
        if not capture.isOpened():
            detail = Path(job["log"]).read_text(encoding="utf-8", errors="replace")[-1000:].strip()
            detail = detail.replace(job["url"], "[URL stream]")
            raise RuntimeError("Kamera offline atau URL stream tidak dapat dibuka." + (f" Detail OpenCV: {detail}" if detail else ""))

        width = int(capture.get(cv2.CAP_PROP_FRAME_WIDTH) or 0)
        height = int(capture.get(cv2.CAP_PROP_FRAME_HEIGHT) or 0)
        fps = float(capture.get(cv2.CAP_PROP_FPS) or 0)
        if not (1 <= fps <= 60):
            fps = 20.0

        frames = queue.Queue(maxsize=2)
        reader_errors = []
        last_frame_at = [time.time()]

        def read_frames():
            while not reader_stop.is_set():
                ok, frame = capture.read()
                if ok and frame is not None:
                    last_frame_at[0] = time.time()
                    try:
                        frames.put_nowait(frame)
                    except queue.Full:
                        try:
                            frames.get_nowait()
                            frames.put_nowait(frame)
                        except queue.Empty:
                            pass
                elif time.time() - last_frame_at[0] > 8:
                    reader_errors.append("Koneksi kamera terputus saat merekam.")
                    return
                else:
                    time.sleep(0.05)

        threading.Thread(target=read_frames, name=f"cctv-{job['camera_id']}-reader", daemon=True).start()
        frame_deadline = time.time() + 10
        first_frame = None
        while time.time() < frame_deadline and first_frame is None:
            try:
                first_frame = frames.get(timeout=0.1)
                height, width = first_frame.shape[:2]
            except queue.Empty:
                pass
            if os.path.exists(job["stop"]):
                raise RuntimeError("Perekaman dibatalkan sebelum kamera mengirim frame.")
        if first_frame is None:
            raise RuntimeError("Stream tersambung, tetapi kamera tidak mengirim frame video.")

        output.parent.mkdir(parents=True, exist_ok=True)
        writer = cv2.VideoWriter(str(output), cv2.VideoWriter_fourcc(*"avc1"), fps, (width, height))
        if not writer.isOpened():
            raise RuntimeError("OpenCV gagal menyiapkan encoder MP4 pada folder storage.")

        writer.write(first_frame)
        write_status(status_path, state="recording", pid=pid, output=str(output), elapsed_seconds=0, width=width, height=height, fps=fps)
        last_status_at = time.time()
        while not os.path.exists(job["stop"]):
            if reader_errors:
                raise RuntimeError(reader_errors[0])
            try:
                frame = frames.get(timeout=0.2)
                if frame.shape[1] != width or frame.shape[0] != height:
                    frame = cv2.resize(frame, (width, height))
                writer.write(frame)
            except queue.Empty:
                if time.time() - last_frame_at[0] > 8:
                    raise RuntimeError("Koneksi kamera terputus saat merekam.")

            if time.time() - last_status_at >= 1:
                write_status(
                    status_path,
                    state="recording",
                    pid=pid,
                    output=str(output),
                    elapsed_seconds=max(0, int(time.time() - started)),
                    width=width,
                    height=height,
                    fps=fps,
                )
                last_status_at = time.time()
            time.sleep(0.01)

        write_status(status_path, state="stopping", pid=pid, output=str(output), elapsed_seconds=max(0, int(time.time() - started)))
        writer.release()
        writer = None
        reader_stop.set()
        capture = None
        if not output.exists() or output.stat().st_size == 0:
            raise RuntimeError("OpenCV tidak menghasilkan file MP4.")
        validation = cv2.VideoCapture()
        valid_open = validation.open(
            str(output),
            cv2.CAP_FFMPEG,
            [cv2.CAP_PROP_OPEN_TIMEOUT_MSEC, 5000, cv2.CAP_PROP_READ_TIMEOUT_MSEC, 5000],
        )
        valid_frame = validation.read()[0] if valid_open else False
        validation.release()
        if not valid_frame:
            raise RuntimeError("File MP4 tersimpan tetapi gagal dibuka ulang oleh OpenCV.")
        write_status(status_path, state="stopped", pid=pid, output=str(output), elapsed_seconds=max(0, int(time.time() - started)))
        return 0
    except Exception as error:
        if writer is not None:
            writer.release()
        reader_stop.set()
        detail = str(error)
        try:
            log_tail = Path(job["log"]).read_text(encoding="utf-8", errors="replace")[-1000:].strip()
            log_tail = log_tail.replace(job["url"], "[URL stream]")
            if log_tail and log_tail not in detail:
                detail += f" Detail OpenCV: {log_tail}"
        except OSError:
            pass
        write_status(status_path, state="error", pid=pid, output=str(output), elapsed_seconds=max(0, int(time.time() - started)), error=detail)
        return 1


def ensure_browser_mp4(path):
    import cv2

    source = Path(path)
    capture = cv2.VideoCapture(str(source))
    if not capture.isOpened():
        capture.release()
        raise RuntimeError("File rekaman tidak dapat dibuka untuk diproses.")
    fourcc = int(capture.get(cv2.CAP_PROP_FOURCC))
    codec = "".join(chr((fourcc >> (8 * index)) & 0xFF) for index in range(4)).lower()
    if codec in ("avc1", "h264"):
        capture.release()
        return

    fps = float(capture.get(cv2.CAP_PROP_FPS) or 0)
    if not (1 <= fps <= 60):
        fps = 20.0
    width = int(capture.get(cv2.CAP_PROP_FRAME_WIDTH) or 0)
    height = int(capture.get(cv2.CAP_PROP_FRAME_HEIGHT) or 0)
    temporary = source.with_name(source.stem + ".h264-tmp.mp4")
    writer = cv2.VideoWriter(str(temporary), cv2.VideoWriter_fourcc(*"avc1"), fps, (width, height))
    if not writer.isOpened():
        capture.release()
        raise RuntimeError("Encoder H.264 belum siap. Rekaman asli tetap aman.")

    try:
        while True:
            ok, frame = capture.read()
            if not ok:
                break
            writer.write(frame)
    finally:
        capture.release()
        writer.release()

    check = cv2.VideoCapture(str(temporary))
    valid = check.isOpened() and check.read()[0]
    check.release()
    if not valid:
        temporary.unlink(missing_ok=True)
        raise RuntimeError("Konversi H.264 gagal divalidasi; file asli tetap aman.")
    os.replace(temporary, source)


if __name__ == "__main__":
    if len(sys.argv) == 3 and sys.argv[1] == "--validate":
        import cv2
        media = cv2.VideoCapture(sys.argv[2], cv2.CAP_FFMPEG, [cv2.CAP_PROP_OPEN_TIMEOUT_MSEC, 5000, cv2.CAP_PROP_READ_TIMEOUT_MSEC, 5000])
        valid = media.isOpened() and media.read()[0]
        media.release()
        raise SystemExit(0 if valid else 1)
    if len(sys.argv) == 3 and sys.argv[1] == "--ensure-browser-mp4":
        try:
            ensure_browser_mp4(sys.argv[2])
        except Exception as error:
            print(str(error), file=sys.stderr)
            raise SystemExit(1)
        raise SystemExit(0)
    if len(sys.argv) != 2:
        raise SystemExit("Usage: cctv_recorder.py <job.json>")
    raise SystemExit(main(sys.argv[1]))
