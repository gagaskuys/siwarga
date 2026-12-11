<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kamera extends Model
{
    protected $table = 'kamera';
    protected $fillable = ['nama', 'lokasi', 'url_aliran', 'peran_akses', 'aktif', 'pid_perekam', 'status_perekam', 'kesalahan_perekam', 'perekaman_dimulai_pada'];

    public function alamatAliranPeramban(): ?string
    {
        $source = trim((string) $this->url_aliran);
        if ($source === '') {
            return null;
        }

        $parts = parse_url($source);
        if (! is_array($parts) || empty($parts['host'])) {
            return $source;
        }

        $host = $parts['host'];
        $port = $parts['port'] ?? null;
        $path = $parts['path'] ?? '';
        $isIpWebcam = $port === 8080 && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);

        if (! $isIpWebcam) {
            return $source;
        }

        $userInfo = '';
        if (isset($parts['user'])) {
            $userInfo = rawurlencode($parts['user']);
            if (isset($parts['pass'])) {
                $userInfo .= ':'.rawurlencode($parts['pass']);
            }
            $userInfo .= '@';
        }
        $url = 'http://'.$userInfo.$host.':'.$port;
        $url .= ($path === '' || $path === '/') ? '/video' : $path;
        if (isset($parts['query'])) {
            $url .= '?'.$parts['query'];
        }
        if (isset($parts['fragment'])) {
            $url .= '#'.$parts['fragment'];
        }

        return $url;
    }

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'perekaman_dimulai_pada' => 'datetime'];
    }

    public function rekaman(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RekamanKamera::class, 'kamera_id')->orderByDesc('direkam_pada');
    }
}
