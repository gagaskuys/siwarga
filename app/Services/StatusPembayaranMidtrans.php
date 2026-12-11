<?php

namespace App\Services;

use App\Models\TransaksiKeuangan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StatusPembayaranMidtrans
{
    public function perbaruiStatus(TransaksiKeuangan $entry): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $paymentReference = $entry->referensi_pembayaran;
        $statusUrl = $this->alamatStatus($paymentReference);

        if ($entry->status !== 'submitted' || ! is_string($paymentReference) || $paymentReference === '' || $serverKey === '' || $statusUrl === null) {
            return false;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->get($statusUrl);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        if (! $response->successful()) {
            report(new RuntimeException('Midtrans status check failed with HTTP '.$response->status().'.'));

            return false;
        }

        $orderId = $response->json('order_id');
        $grossAmount = $response->json('gross_amount');
        $transactionStatus = $response->json('transaction_status');
        $fraudStatus = $response->json('fraud_status');

        if (
            $orderId !== $paymentReference
            || ! is_string($grossAmount)
            || ! $this->nominalSesuai($grossAmount, (string) $entry->jumlah)
            || ! is_string($transactionStatus)
        ) {
            report(new RuntimeException('Midtrans returned a mismatched or incomplete payment status.'));

            return false;
        }

        $this->terapkanStatus($entry, $transactionStatus, is_string($fraudStatus) ? $fraudStatus : null);

        return true;
    }

    public function terapkanStatus(TransaksiKeuangan $entry, string $transactionStatus, ?string $fraudStatus): void
    {
        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        if ($isPaid && $entry->status !== 'verified') {
            $entry->update([
                'status' => 'verified',
                'diverifikasi_pada' => now(),
                'nomor_kwitansi' => 'MID-'.strtoupper(substr(hash('sha256', (string) $entry->referensi_pembayaran), 0, 12)),
            ]);
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true) && $entry->status === 'submitted') {
            $entry->update([
                'status' => 'pending',
                'referensi_pembayaran' => null,
                'token_snap' => null,
                'url_pengalihan_snap' => null,
            ]);
        }
    }

    private function alamatStatus(string $paymentReference): ?string
    {
        $snapUrl = (string) config('services.midtrans.snap_url');
        $parts = parse_url($snapUrl);
        $host = $parts['host'] ?? null;

        if (! is_string($host) || ! str_starts_with($host, 'app.')) {
            return null;
        }

        $scheme = $parts['scheme'] ?? 'https';
        $authority = 'api.'.substr($host, 4);
        if (isset($parts['port'])) {
            $authority .= ':'.$parts['port'];
        }

        return $scheme.'://'.$authority.'/v2/'.rawurlencode($paymentReference).'/status';
    }

    private function nominalSesuai(string $paymentAmount, string $entryAmount): bool
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $paymentAmount)) {
            return false;
        }

        [$whole, $fraction] = array_pad(explode('.', $paymentAmount, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';

        return $whole.'.'.str_pad($fraction, 2, '0') === number_format((float) $entryAmount, 2, '.', '');
    }
}
