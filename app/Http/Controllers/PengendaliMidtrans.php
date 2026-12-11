<?php

namespace App\Http\Controllers;

use App\Models\TransaksiKeuangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengendaliMidtrans extends Pengendali
{
    public function terimaNotifikasi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['sometimes', 'string'],
        ]);

        $serverKey = (string) config('services.midtrans.server_key');
        abort_if($serverKey === '', 503, 'Konfigurasi Midtrans belum lengkap.');

        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        abort_unless(hash_equals($expected, $data['signature_key']), 403, 'Signature Midtrans tidak valid.');

        $entry = TransaksiKeuangan::where('referensi_pembayaran', $data['order_id'])->firstOrFail();
        $notificationAmount = $this->normalkanNominal($data['gross_amount']);
        $entryAmount = $this->normalkanNominal((string) $entry->jumlah);
        abort_unless($notificationAmount !== null && $notificationAmount === $entryAmount, 422, 'Nominal transaksi tidak cocok.');

        $isPaid = $data['transaction_status'] === 'settlement'
            || ($data['transaction_status'] === 'capture' && ($data['fraud_status'] ?? null) === 'accept');
        if ($isPaid) {
            if ($entry->status !== 'verified') {
                $entry->update([
                    'status' => 'verified',
                    'diverifikasi_pada' => now(),
                    'nomor_kwitansi' => 'MID-'.strtoupper(substr(hash('sha256', $data['order_id']), 0, 12)),
                ]);
            }
        } elseif (in_array($data['transaction_status'], ['deny', 'cancel', 'expire', 'failure'], true) && $entry->status === 'submitted') {
            $entry->update([
                'status' => 'pending',
                'referensi_pembayaran' => null,
                'token_snap' => null,
                'url_pengalihan_snap' => null,
            ]);
        }

        return response()->json(['received'=>true]);
    }

    private function normalkanNominal(string $amount): ?string
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';

        return $whole.'.'.str_pad($fraction, 2, '0');
    }
}
