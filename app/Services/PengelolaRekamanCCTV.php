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
        $state = $this->bacaStatusWorker($camera);
        if (! $camera->aktif || ! filled($camera->url_aliran)) {
            if (in_array($state['state'] ?? null, ['starting', 'recording', 'stopping'], true)) {
                $this->hentikan($camera);
            }

            return;
        }

        if (in_array($state['state'] ?? null, ['starting', 'recording', 'stopping'], true)) {
            $statusPath = $this->direktoriWorker($camera).DIRECTORY_SEPARATOR.'status.json';
            $statusIsStale = is_file($statusPath) && filemtime($statusPath) < now()->subSeconds(15)->timestamp;
            if ($statusIsStale) {
                $stopPath = $this->direktoriWorker($camera).DIRECTORY_SEPARATOR.'stop.flag';
                $stopRequested = is_file($stopPath);
                $output = $state['output'] ?? null;
                $outputIsIdle = ! $output || ! is_file($output) || filemtime($output) < now()->subSeconds(5)->timestamp;

                if ($stopRequested && $outputIsIdle) {
                    $camera->update(['pid_perekam' => null, 'status_perekam' => 'stopped', 'kesalahan_perekam' => null]);
                    $this->imporRekaman($camera, $output, true);
                    @unlink($stopPath);

                    return;
                }

                $camera->update([
                    'pid_perekam' => (int) ($state['pid'] ?? 0) ?: null,
                    'status_perekam' => $stopRequested ? 'stopping' : 'error',
                    'kesalahan_perekam' => $stopRequested ? null : 'Worker CCTV berhenti memperbarui status. Coba hentikan lalu mulai ulang rekaman.',
                ]);

                return;
            }

            $workerState = $state['state'];
            $visibleState = $camera->status_perekam === 'stopping' && in_array($workerState, ['starting', 'recording'], true)
                ? 'stopping'
                : $workerState;
            $camera->update([
                'pid_perekam' => (int) ($state['pid'] ?? 0) ?: null,
                'status_perekam' => $visibleState,
                'kesalahan_perekam' => null,
            ]);

            return;
        }

        if (($state['state'] ?? null) === 'error') {
            $camera->update([
                'pid_perekam' => null,
                'status_perekam' => 'error',
                'kesalahan_perekam' => $state['error'] ?? 'Worker rekaman gagal.',
            ]);

            return;
        }

        if ($camera->pid_perekam || in_array($camera->status_perekam, ['recording', 'starting', 'stopping'], true)) {
            $camera->update(['pid_perekam' => null, 'status_perekam' => 'stopped']);
            $this->imporRekaman($camera, $state['output'] ?? null);
        }

    }

    public function mulai(Kamera $camera): void
    {
        if (! $camera->aktif || ! filled($camera->url_aliran)) {
            throw new \RuntimeException('Aktifkan kamera dan pastikan URL stream sudah diatur sebelum merekam.');
        }

        $state = $this->bacaStatusWorker($camera);
        if (in_array($state['state'] ?? null, ['starting', 'recording', 'stopping'], true)) {
            $statusPath = $this->direktoriWorker($camera).DIRECTORY_SEPARATOR.'status.json';
            $stale = is_file($statusPath) && filemtime($statusPath) < now()->subSeconds(15)->timestamp;
            if (! $stale) {
                $camera->update([
                    'pid_perekam' => (int) ($state['pid'] ?? 0) ?: null,
                    'status_perekam' => $state['state'],
                    'kesalahan_perekam' => null,
                ]);

                return;
            }

            // A dead worker leaves status.json behind. Import its last valid file,
            // then clear the stale marker so Start can create a fresh worker.
            $this->imporRekaman($camera, $state['output'] ?? null, true);
            @unlink($this->direktoriWorker($camera).DIRECTORY_SEPARATOR.'stop.flag');
            @unlink($statusPath);
            $camera->update(['pid_perekam' => null, 'status_perekam' => 'stopped', 'kesalahan_perekam' => null]);
        }

        try {
        $worker = $this->binaryPython();
        $this->siapkanDirektoriWorker($camera);
        $directory = $this->direktoriWorker($camera);
        $recordingDirectory = Storage::disk('public')->path('cctv-recordings/auto/'.$camera->id);
        Storage::disk('public')->makeDirectory('cctv-recordings/auto/'.$camera->id);
        $session = now()->format('Ymd_His_u').'_'.uniqid();
        $output = $recordingDirectory.DIRECTORY_SEPARATOR.'kamera_'.$camera->id.'_'.$session.'.mp4';
        $job = [
            'camera_id' => $camera->id,
            'url' => $camera->alamatAliranPeramban(),
            'output' => $output,
            'status' => $directory.DIRECTORY_SEPARATOR.'status.json',
            'stop' => $directory.DIRECTORY_SEPARATOR.'stop.flag',
            'log' => $directory.DIRECTORY_SEPARATOR.'opencv.log',
            'started_at' => now()->toIso8601String(),
        ];
        @unlink($job['stop']);
        @unlink($job['status']);
        @unlink($job['log']);
        file_put_contents($directory.DIRECTORY_SEPARATOR.'job.json', json_encode($job, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        $script = base_path('scripts/cctv_recorder.py');
        $launcher = new Process([$worker, $script, $directory.DIRECTORY_SEPARATOR.'job.json']);
        $launcher->setWorkingDirectory(base_path());
        $launcher->setTimeout(10);
        $commandLine = $launcher->getCommandLine();
        $windowsRoot = getenv('SystemRoot') ?: 'C:\\Windows';
        $shell = Process::fromShellCommandline('start "" /B '.$commandLine.' >NUL 2>&1');
        $shell->setWorkingDirectory(base_path());
        $shell->setTimeout(8);
        $environment = getenv();
        $environment = is_array($environment) ? $environment : [];
        $shell->setEnv(array_merge($environment, [
            'SystemRoot' => $windowsRoot,
            'WINDIR' => $windowsRoot,
            'PATH' => getenv('PATH') ?: ($windowsRoot.'\\System32;'.$windowsRoot),
            'TEMP' => getenv('TEMP') ?: sys_get_temp_dir(),
            'TMP' => getenv('TMP') ?: sys_get_temp_dir(),
        ]));
        $camera->update(['pid_perekam' => null, 'status_perekam' => 'starting', 'kesalahan_perekam' => null]);

            $shell->mustRun();
            $deadline = microtime(true) + 12;
            do {
                usleep(250_000);
                $state = $this->bacaStatusWorker($camera);
                if (($state['state'] ?? null) === 'recording') {
                    $camera->update([
                        'pid_perekam' => (int) ($state['pid'] ?? 0) ?: null,
                        'status_perekam' => 'recording',
                        'perekaman_dimulai_pada' => now(),
                        'kesalahan_perekam' => null,
                    ]);

                    return;
                }
                if (($state['state'] ?? null) === 'error') {
                    throw new \RuntimeException($state['error'] ?? 'OpenCV gagal membuka stream kamera.');
                }
            } while (microtime(true) < $deadline);

            $state = $this->bacaStatusWorker($camera);
            throw new \RuntimeException($state['error'] ?? 'Worker rekaman tidak merespons. Periksa instalasi Python dan OpenCV.');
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
        $directory = $this->direktoriWorker($camera);
        $state = $this->bacaStatusWorker($camera);
        if (in_array($state['state'] ?? null, ['recording', 'starting', 'stopping'], true)) {
            if (($state['state'] ?? null) !== 'stopping') {
                $camera->update(['status_perekam' => 'stopping']);
            }
            file_put_contents($directory.DIRECTORY_SEPARATOR.'stop.flag', 'stop');
            return;
        }

        $camera->update([
            'pid_perekam' => null,
            'status_perekam' => ($state['state'] ?? null) === 'error' ? 'error' : 'stopped',
            'kesalahan_perekam' => $state['error'] ?? null,
        ]);
        if (($state['state'] ?? null) === 'stopped') {
            $this->imporRekaman($camera, $state['output'] ?? null);
        }
    }

    public function durasi(Kamera $camera): int
    {
        if (! $camera->perekaman_dimulai_pada || $camera->status_perekam !== 'recording') {
            return 0;
        }

        return max(0, now()->diffInSeconds($camera->perekaman_dimulai_pada));
    }

    public function pastikanFormatPutar(string $path): void
    {
        $process = new Process([$this->binaryPython(), base_path('scripts/cctv_recorder.py'), '--ensure-browser-mp4', $path]);
        $process->setWorkingDirectory(base_path())->setTimeout(180);
        if ($process->run() !== 0) {
            throw new \RuntimeException(trim($process->getErrorOutput()) ?: 'Video belum dapat disiapkan untuk browser.');
        }
    }

    private function binaryPython(): string
    {
        foreach ([
            config('services.python.binary', 'python'),
            'C:\\laragon\\bin\\python\\python-3.10\\python.exe',
            'python',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        if (trim((string) shell_exec('where python 2>NUL')) !== '') {
            return 'python';
        }

        throw new \RuntimeException('Python tidak ditemukan. Atur PYTHON_BINARY ke python.exe Laragon.');
    }

    private function direktoriWorker(Kamera $camera): string
    {
        return storage_path('app/private/cctv-recorder/'.$camera->id);
    }

    private function siapkanDirektoriWorker(Kamera $camera): void
    {
        $directory = $this->direktoriWorker($camera);
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Folder kontrol worker rekaman tidak dapat dibuat.');
        }
    }

    private function bacaStatusWorker(Kamera $camera): array
    {
        $path = $this->direktoriWorker($camera).DIRECTORY_SEPARATOR.'status.json';
        if (! is_file($path)) {
            return [];
        }

        $state = json_decode((string) @file_get_contents($path), true);

        return is_array($state) ? $state : [];
    }

    private function imporRekaman(Kamera $camera, ?string $fullPath, bool $validate = false): void
    {
        if (! $fullPath || ! is_file($fullPath)) {
            return;
        }

        $disk = Storage::disk('public');
        $base = $disk->path('cctv-recordings/auto/'.$camera->id);
        $relative = ltrim(str_replace('\\', '/', substr($fullPath, strlen($base))), '/');
        $path = 'cctv-recordings/auto/'.$camera->id.'/'.$relative;
        if (! $disk->exists($path) || RekamanKamera::where('jalur_berkas', $path)->exists()) {
            return;
        }

        if (filesize($disk->path($path)) < 1) {
            return;
        }
        if ($validate && ! $this->validMp4($disk->path($path))) {
            return;
        }

        $recordedAt = Carbon::createFromTimestamp($disk->lastModified($path));
        RekamanKamera::create([
            'kamera_id' => $camera->id,
            'judul' => 'Rekaman CCTV · '.$camera->nama.' · '.$recordedAt->format('d M Y H:i'),
            'jalur_berkas' => $path,
            'tipe_mime' => 'video/mp4',
            'direkam_pada' => $recordedAt,
        ]);
    }

    private function validMp4(string $path): bool
    {
        try {
            $process = new Process([$this->binaryPython(), base_path('scripts/cctv_recorder.py'), '--validate', $path]);
            $process->setWorkingDirectory(base_path())->setTimeout(8);

            return $process->run() === 0;
        } catch (Throwable) {
            return false;
        }
    }
}
