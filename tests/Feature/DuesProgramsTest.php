<?php

namespace Tests\Feature;

use App\Models\ProgramIuran;
use App\Models\TransaksiKeuangan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DuesProgramsTest extends TestCase
{
    use RefreshDatabase;

    public function test_rt_creates_fixed_program_bills_for_only_its_residents(): void
    {
        $rt = Pengguna::factory()->create([
            'role' => 'rt',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $residentOne = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $residentTwo = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '03',
            'rw_number' => '07',
        ]);

        $response = $this->actingAs($rt)->post(route('rt.dues-programs.store'), [
            'judul' => 'Pembangunan jembatan',
            'deskripsi' => 'Iuran untuk bahan pembangunan jembatan.',
            'amount_mode' => 'fixed',
            'jumlah' => 50000,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $program = ProgramIuran::query()->firstOrFail();
        $this->assertDatabaseHas('program_iuran', [
            'id' => $program->id,
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('transaksi_keuangan', 2);
        $this->assertDatabaseHas('transaksi_keuangan', [
            'program_iuran_id' => $program->id,
            'warga_id' => $residentOne->id,
            'jumlah' => 50000,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('transaksi_keuangan', [
            'program_iuran_id' => $program->id,
            'warga_id' => $residentTwo->id,
            'jumlah' => 50000,
            'status' => 'pending',
        ]);

        $this->actingAs($rt)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Program iuran')
            ->assertSee('Pembangunan jembatan')
            ->assertSee('0 / 2 warga lunas');

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.snap_url' => 'https://sandbox.example.test/snap',
            'services.midtrans.notification_url' => 'https://test-host.example/midtrans/notifikasi',
        ]);
        Http::fake([
            'https://sandbox.example.test/snap' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://sandbox.example.test/pay/123',
            ], 201),
        ]);

        $entry = TransaksiKeuangan::query()->where('warga_id', $residentOne->id)->firstOrFail();
        $this->actingAs($residentOne)
            ->post(route('resident.dues.pay', $entry), ['metode_pembayaran' => 'bca_va'])
            ->assertOk()
            ->assertViewIs('warga.pembayaran')
            ->assertViewHas('snapToken', 'sandbox-token')
            ->assertViewHas('snapJsUrl', 'https://app.sandbox.midtrans.com/snap/snap.js')
            ->assertSee('window.snap.pay');
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $entry->id,
            'metode_pembayaran' => 'bca_va',
        ]);
        Http::assertSent(fn ($request) => $request['enabled_payments'] === ['bca_va']);
        Http::assertSent(fn ($request) => $request->hasHeader(
            'X-Override-Notification',
            'https://test-host.example/midtrans/notifikasi'
        ));
    }

    public function test_rw_voluntary_program_lets_residents_choose_a_midtrans_amount(): void
    {
        $rw = Pengguna::factory()->create([
            'role' => 'rw',
            'rw_number' => '07',
        ]);
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $otherRwResident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '01',
            'rw_number' => '08',
        ]);

        $response = $this->actingAs($rw)->post(route('rw.dues-programs.store'), [
            'judul' => 'Bantuan warga',
            'deskripsi' => 'Kontribusi seikhlasnya untuk warga yang membutuhkan.',
            'amount_mode' => 'voluntary',
            'jumlah' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $program = ProgramIuran::query()->firstOrFail();
        $this->assertNull($program->jumlah);
        $this->assertDatabaseCount('transaksi_keuangan', 0);

        $this->actingAs($rw)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bantuan warga')
            ->assertSee('Seikhlasnya');

        $this->actingAs($otherRwResident)
            ->post(route('resident.dues-programs.pay', $program), ['jumlah' => 10000])
            ->assertNotFound();

        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bantuan warga')
            ->assertSee('Seikhlasnya')
            ->assertSee('Bayar seikhlasnya')
            ->assertSee('QRIS')
            ->assertSee('BCA Virtual Account');

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.snap_url' => 'https://sandbox.example.test/snap',
        ]);
        Http::fake([
            'https://sandbox.example.test/snap' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://sandbox.example.test/pay/123',
            ], 201),
        ]);

        $this->actingAs($resident)
            ->post(route('resident.dues-programs.pay', $program), [
                'jumlah' => 25000,
                'metode_pembayaran' => 'unsupported',
            ])
            ->assertSessionHasErrors('metode_pembayaran');
        $this->assertDatabaseCount('transaksi_keuangan', 0);

        $payment = $this->actingAs($resident)->post(route('resident.dues-programs.pay', $program), [
            'jumlah' => 25000,
            'metode_pembayaran' => 'other_qris',
        ]);

        $payment->assertOk()
            ->assertViewIs('warga.pembayaran')
            ->assertViewHas('snapToken', 'sandbox-token')
            ->assertSee('window.snap.pay');
        $this->assertDatabaseHas('transaksi_keuangan', [
            'program_iuran_id' => $program->id,
            'warga_id' => $resident->id,
            'jumlah' => 25000,
            'status' => 'submitted',
            'token_snap' => 'sandbox-token',
            'metode_pembayaran' => 'other_qris',
        ]);
        $this->assertDatabaseMissing('transaksi_keuangan', [
            'program_iuran_id' => $program->id,
            'warga_id' => $otherRwResident->id,
        ]);
        Http::assertSent(fn ($request) => $request['transaction_details']['gross_amount'] === 25000
            && $request['enabled_payments'] === ['other_qris']);
    }

    public function test_closed_program_cannot_receive_new_voluntary_contributions(): void
    {
        $rw = Pengguna::factory()->create(['role' => 'rw', 'rw_number' => '07']);
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $program = ProgramIuran::create([
            'judul' => 'Program tertutup',
            'deskripsi' => 'Program sudah selesai.',
            'jumlah' => null,
            'nomor_rw' => '07',
            'nomor_rt' => null,
            'dibuat_oleh' => $rw->id,
            'status' => 'active',
        ]);

        $this->actingAs($rw)
            ->patch(route('rw.dues-programs.close', $program))
            ->assertRedirect();
        $this->assertDatabaseHas('program_iuran', ['id' => $program->id, 'status' => 'closed']);

        $this->actingAs($resident)
            ->post(route('resident.dues-programs.pay', $program), ['jumlah' => 10000])
            ->assertNotFound();
        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_production_keys_are_not_sent_to_the_sandbox_endpoint(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $program = ProgramIuran::create([
            'judul' => 'Program iuran',
            'deskripsi' => 'Penggalangan dana warga.',
            'jumlah' => null,
            'nomor_rw' => '07',
            'nomor_rt' => null,
            'status' => 'active',
        ]);
        config([
            'services.midtrans.server_key' => 'Mid-server-production-test-key',
            'services.midtrans.client_key' => 'Mid-client-production-test-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);
        Http::fake();

        $this->actingAs($resident)
            ->post(route('resident.dues-programs.pay', $program), [
                'jumlah' => 10000,
                'metode_pembayaran' => 'qris',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('payment');

        Http::assertNothingSent();
    }

    public function test_missing_sandbox_keys_returns_a_visible_error_without_creating_a_payment(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $program = ProgramIuran::create([
            'judul' => 'Program iuran',
            'deskripsi' => 'Penggalangan dana warga.',
            'jumlah' => null,
            'nomor_rw' => '07',
            'nomor_rt' => null,
            'status' => 'active',
        ]);
        config([
            'services.midtrans.server_key' => '',
            'services.midtrans.client_key' => '',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);
        Http::fake();

        $this->actingAs($resident)
            ->post(route('resident.dues-programs.pay', $program), [
                'jumlah' => 10000,
                'metode_pembayaran' => 'qris',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('payment')
            ->assertSessionHasInput('jumlah', 10000);

        $this->assertDatabaseCount('transaksi_keuangan', 0);
        Http::assertNothingSent();
    }

    public function test_midtrans_connection_failure_keeps_the_invoice_pending(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $entry = TransaksiKeuangan::create([
            'judul' => 'Iuran warga',
            'jenis_transaksi' => 'iuran',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'warga_id' => $resident->id,
            'status' => 'pending',
        ]);
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.snap_url' => 'https://sandbox.example.test/snap',
        ]);
        Http::fake(fn () => throw new ConnectionException('Sandbox is unreachable.'));

        $this->actingAs($resident)
            ->post(route('resident.dues.pay', $entry), ['metode_pembayaran' => 'bca_va'])
            ->assertRedirect()
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $entry->id,
            'status' => 'pending',
            'referensi_pembayaran' => null,
            'token_snap' => null,
        ]);
    }

    public function test_incomplete_midtrans_checkout_response_does_not_submit_the_invoice(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $entry = TransaksiKeuangan::create([
            'judul' => 'Iuran warga',
            'jenis_transaksi' => 'iuran',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'warga_id' => $resident->id,
            'status' => 'pending',
        ]);
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.snap_url' => 'https://sandbox.example.test/snap',
        ]);
        Http::fake([
            'https://sandbox.example.test/snap' => Http::response([
                'redirect_url' => 'https://sandbox.example.test/pay/123',
            ], 201),
        ]);

        $this->actingAs($resident)
            ->post(route('resident.dues.pay', $entry), ['metode_pembayaran' => 'bca_va'])
            ->assertRedirect()
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $entry->id,
            'status' => 'pending',
            'referensi_pembayaran' => null,
            'token_snap' => null,
        ]);
    }

    public function test_submitted_invoice_reopens_snap_checkout_without_creating_another_transaction(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $entry = TransaksiKeuangan::create([
            'judul' => 'Iuran warga',
            'jenis_transaksi' => 'iuran',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'warga_id' => $resident->id,
            'status' => 'submitted',
            'referensi_pembayaran' => 'SIWAGRA-1-20261207080000-ABCDE',
            'token_snap' => 'existing-sandbox-token',
            'url_pengalihan_snap' => 'https://sandbox.example.test/pay/123',
            'metode_pembayaran' => 'bca_va',
        ]);
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);
        Http::fake();

        $this->actingAs($resident)
            ->post(route('resident.dues.pay', $entry))
            ->assertOk()
            ->assertViewIs('warga.pembayaran')
            ->assertViewHas('snapToken', 'existing-sandbox-token');

        Http::assertNothingSent();
    }

    public function test_dashboard_reconciles_paid_midtrans_invoice_when_notification_was_missed(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $program = ProgramIuran::create([
            'judul' => 'Iuran kebersihan',
            'deskripsi' => 'Iuran bulanan warga.',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => null,
            'status' => 'active',
        ]);
        $paymentReference = 'SIWAGRA-1-20261207080000-ABCDE';
        $entry = TransaksiKeuangan::create([
            'judul' => 'Iuran kebersihan',
            'jenis_transaksi' => 'iuran',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'warga_id' => $resident->id,
            'program_iuran_id' => $program->id,
            'status' => 'submitted',
            'referensi_pembayaran' => $paymentReference,
            'token_snap' => 'existing-sandbox-token',
            'url_pengalihan_snap' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test',
            'metode_pembayaran' => 'bca_va',
        ]);
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$paymentReference.'/status' => Http::response([
                'order_id' => $paymentReference,
                'gross_amount' => '50000.00',
                'transaction_status' => 'settlement',
            ]),
        ]);

        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Terima kasih')
            ->assertDontSee('Lanjutkan pembayaran');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $entry->id,
            'status' => 'verified',
        ]);
        $this->assertNotNull($entry->fresh()->diverifikasi_pada);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$paymentReference.'/status');
    }

    public function test_program_payment_opens_snap_popup_checkout(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $program = ProgramIuran::create([
            'judul' => 'Iuran kebersihan',
            'deskripsi' => 'Iuran bulanan warga.',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => null,
            'status' => 'active',
        ]);
        $entry = TransaksiKeuangan::create([
            'judul' => 'Iuran kebersihan',
            'jenis_transaksi' => 'iuran',
            'jumlah' => 50000,
            'nomor_rw' => '07',
            'nomor_rt' => '02',
            'warga_id' => $resident->id,
            'program_iuran_id' => $program->id,
            'status' => 'pending',
        ]);
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'program-sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/program',
            ], 201),
        ]);

        $this->actingAs($resident)
            ->post(route('resident.dues-programs.pay', $program), ['metode_pembayaran' => 'bca_va'])
            ->assertOk()
            ->assertViewIs('warga.pembayaran')
            ->assertViewHas('snapToken', 'program-sandbox-token');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $entry->id,
            'status' => 'submitted',
            'metode_pembayaran' => 'bca_va',
        ]);
    }
}
