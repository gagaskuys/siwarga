<?php

namespace Tests\Feature;

use App\Models\TransaksiKeuangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-server-notification-test-key']);
    }

    public function test_settlement_notification_marks_the_matching_entry_as_paid(): void
    {
        $entry = $this->submittedEntry();

        $this->postJson(route('midtrans.notification'), $this->notification($entry))
            ->assertOk()
            ->assertExactJson(['received' => true]);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $entry->id,
            'status' => 'verified',
            'nomor_kwitansi' => 'MID-'.strtoupper(substr(hash('sha256', $entry->referensi_pembayaran), 0, 12)),
        ]);
        $this->assertNotNull($entry->fresh()->diverifikasi_pada);
    }

    public function test_pending_notification_keeps_the_entry_submitted(): void
    {
        $entry = $this->submittedEntry();

        $this->postJson(route('midtrans.notification'), $this->notification($entry, [
            'transaction_status' => 'pending',
        ]))->assertOk();

        $this->assertSame('submitted', $entry->fresh()->status);
    }

    public function test_capture_with_challenge_fraud_status_does_not_mark_entry_as_paid(): void
    {
        $entry = $this->submittedEntry();

        $this->postJson(route('midtrans.notification'), $this->notification($entry, [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]))->assertOk();

        $this->assertSame('submitted', $entry->fresh()->status);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $entry = $this->submittedEntry();
        $payload = $this->notification($entry);
        $payload['signature_key'] = 'invalid-signature';

        $this->postJson(route('midtrans.notification'), $payload)->assertForbidden();

        $this->assertSame('submitted', $entry->fresh()->status);
    }

    public function test_notification_with_a_different_amount_is_rejected(): void
    {
        $entry = $this->submittedEntry();

        $this->postJson(route('midtrans.notification'), $this->notification($entry, [
            'gross_amount' => '50000.01',
        ]))->assertUnprocessable();

        $this->assertSame('submitted', $entry->fresh()->status);
    }

    public function test_failed_payment_notification_resets_the_checkout_for_retry(): void
    {
        $entry = $this->submittedEntry();

        $this->postJson(route('midtrans.notification'), $this->notification($entry, [
            'transaction_status' => 'expire',
        ]))->assertOk();

        $entry->refresh();
        $this->assertSame('pending', $entry->status);
        $this->assertNull($entry->referensi_pembayaran);
        $this->assertNull($entry->token_snap);
        $this->assertNull($entry->url_pengalihan_snap);
    }

    private function submittedEntry(): TransaksiKeuangan
    {
        return TransaksiKeuangan::create([
            'judul' => 'Iuran warga',
            'jenis_transaksi' => 'iuran',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'status' => 'submitted',
            'referensi_pembayaran' => 'SIWAGRA-42-20261207080000-ABCDE',
            'token_snap' => 'sandbox-snap-token',
            'url_pengalihan_snap' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test',
            'metode_pembayaran' => 'bca_va',
        ]);
    }

    private function notification(TransaksiKeuangan $entry, array $overrides = []): array
    {
        $data = array_merge([
            'order_id' => $entry->referensi_pembayaran,
            'status_code' => '200',
            'gross_amount' => number_format((float) $entry->jumlah, 2, '.', ''),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ], $overrides);
        $data['signature_key'] = hash(
            'sha512',
            $data['order_id'].$data['status_code'].$data['gross_amount'].config('services.midtrans.server_key')
        );

        return $data;
    }
}
