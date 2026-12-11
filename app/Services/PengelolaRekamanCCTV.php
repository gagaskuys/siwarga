<?php

namespace App\Services;

use App\Models\Kamera;
use App\Models\RekamanKamera;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

class PengelolaRekamanCCTV
{
    public function sinkronkan(): void
    {
        foreach (Kamera::query()->get() as $camera) {
            $this->sinkronkanKamera($camera);
        }
    }

    public function sinkronkanKamera(Kamera $camera): void
    {
        if (! $camera->aktif || ! filled($camera->url_aliran)) {
            $this->hentikan($camera);
            $this->imporSegmen($camera, true);

            return;
        }

        $this->imporSegmen($camera);
        if ($camera->pid_perekam && $this->prosesMasihAktif((int) $camera->pid_perekam)) {
            $camera->update(['status_perekam' => 'recording', 'kesalahan_perekam' => null]);

            return;
        }

        $camera->update(['pid_perekam' => null, 'status_perekam' => 'starting']);
        try {
            $binary = (string) config('services.ffmpeg.binary', 'ffmpeg');
            $check = (new Process([$binary, '-version']))->setTimeout(8);
            if ($check->run() !== 0) {
                throw new \RuntimeException('FFmpeg tidak ditemukan. Pasang FFmpeg dan atur FFMPEG_BINARY.');
            }
            $pid = $this->jalankan($this->argumenFfmpeg($camera));
            $camera->update([
                'pid_perekam' => $pid,
                'status_perekam' => 'recording',
                'perekaman_dimulai_pada' => now(),
                'kesalahan_perekam' => null,
            ]);
        } catch (Throwable $exception) {
            $camera->update([
                'pid_perekam' => null,
                'status_perekam' => 'error',
                'kesalahan_perekam' => $exception->getMessage(),
            ]);
        }
    }

    public function hentikan(Kamera $camera): void
    {
        $pid = (int) $camera->pid_perekam;
        if ($pid > 0) {
            try {
                if (PHP_OS_FAMILY === 'Windows') {
                    (new Process(['taskkill.exe', '/PID', (string) $pid, '/T', '/F']))->setTimeout(8)->run();
                } elseif (function_exists('posix_kill')) {
                    @posix_kill($pid, SIGTERM);
                }
            } catch (Throwable) {
                // Continue and clear the stale process state.
            }
        }

        $camera->update(['pid_perekam' => null, 'status_perekam' => 'stopped', 'kesalahan_perekam' => null]);
    }

    private function argumenFfmpeg(Kamera $camera): array
    {
        $directory = 'camera-recordings/auto/'.$camera->id;
        Storage::disk('local')->makeDirectory($directory);
        $outputPattern = Storage::disk('local')->path($directory.DIRECTORY_SEPARATOR.'camera_'.$camera->id.'_%Y%m%d_%H%M%S.mp4');
        $segmentSeconds = max(60, (int) config('services.ffmpeg.segment_seconds', 300));

        return [
            (string) config('services.ffmpeg.binary', 'ffmpeg'),
            '-hide_banner', '-loglevel', 'error', '-nostdin',
            '-reconnect', '1', '-reconnect_streamed', '1', '-reconnect_on_network_error', '1', '-reconnect_at_eof', '1', '-reconnect_delay_max', '10',
            '-f', 'mpjpeg', '-i', (string) $camera->alamatAliranPeramban(),
            '-an', '-c:v', 'libx264', '-preset', 'veryfast', '-tune', 'zerolatency', '-crf', '28', '-pix_fmt', 'yuv420p',
            '-f', 'segment', '-segment_time', (string) $segmentSeconds, '-reset_timestamps', '1', '-strftime', '1',
            '-segment_format', 'mp4', $outputPattern,
        ];
    }

    private function jalankan(array $command): int
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $existingPids = $this->daftarIdProsesFfmpeg();
            $commandLine = (new Process($command))->getCommandLine();
            $launcher = Process::fromShellCommandline('start "" /B '.$commandLine);
            $launcher->setTimeout(10);
            $launcher->mustRun();

            for ($attempt = 0; $attempt < 30; $attempt++) {
                usleep(200_000);
                $newPids = array_values(array_diff($this->daftarIdProsesFfmpeg(), $existingPids));
                if ($newPids !== []) {
                    $pid = (int) end($newPids);
                    usleep(1_000_000);
                    if ($this->prosesMasihAktif($pid)) {
                        return $pid;
                    }

                    throw new \RuntimeException('FFmpeg berhenti saat membuka stream. Periksa server IP Webcam dan jaringan kamera.');
                }
            }

            throw new \RuntimeException('FFmpeg tidak berhasil dijalankan. Periksa alamat stream dan izin jaringan kamera.');
        }

        $commandLine = implode(' ', array_map('escapeshellarg', $command));
        $process = Process::fromShellCommandline('nohup '.$commandLine.' >/dev/null 2>&1 </dev/null & echo $!');
        $process->setTimeout(10);
        $process->mustRun();
        $pid = (int) trim($process->getOutput());
        if ($pid < 1) {
            throw new \RuntimeException('FFmpeg tidak berhasil dijalankan.');
        }

        return $pid;
    }

    private function prosesMasihAktif(int $pid): bool
    {
        if ($pid < 1) {
            return false;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            return in_array($pid, $this->daftarIdProsesFfmpeg(), true);
        }

        return function_exists('posix_kill') && @posix_kill($pid, 0);
    }

    /** @return list<int> */
    private function daftarIdProsesFfmpeg(): array
    {
        $process = (new Process(['tasklist.exe', '/FI', 'IMAGENAME eq ffmpeg.exe', '/FO', 'CSV', '/NH']))->setTimeout(5);
        if ($process->run() !== 0) {
            return [];
        }

        preg_match_all('/^"ffmpeg\.exe","(\d+)"/mi', $process->getOutput(), $matches);

        return array_map('intval', $matches[1] ?? []);
    }

    private function imporSegmen(Kamera $camera, bool $includeRecent = false): void
    {
        $directory = 'camera-recordings/auto/'.$camera->id;
        $disk = Storage::disk('local');
        if (! $disk->exists($directory)) {
            return;
        }

        $probe = (string) config('services.ffmpeg.probe_binary', 'ffprobe');
        $minimumAge = $includeRecent ? 0 : max(60, (int) config('services.ffmpeg.segment_seconds', 300) + 30);
        foreach ($disk->files($directory) as $path) {
            if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp4' || $disk->lastModified($path) > now()->subSeconds($minimumAge)->timestamp) {
                continue;
            }
            if (RekamanKamera::where('jalur_berkas', $path)->exists()) {
                continue;
            }

            $fullPath = $disk->path($path);
            try {
                $result = (new Process([$probe, '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=noprint_wrappers=1:nokey=1', $fullPath]))
                    ->setTimeout(10);
                if ($result->run() !== 0 || ! is_numeric(trim($result->getOutput()))) {
                    continue;
                }
                $recordedAt = Carbon::createFromTimestamp($disk->lastModified($path));
                RekamanKamera::create([
                    'kamera_id' => $camera->id,
                    'judul' => 'Rekaman otomatis · '.$camera->nama.' · '.$recordedAt->format('d M Y H:i'),
                    'jalur_berkas' => $path,
                    'tipe_mime' => 'video/mp4',
                    'direkam_pada' => $recordedAt,
                ]);
            } catch (Throwable) {
                // Leave unreadable or incomplete files out of the history.
            }
        }
    }
}
