<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\PermohonanSurat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentAreaAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_assigns_the_selected_rt_and_rw(): void
    {
        $rt = Pengguna::factory()->create([
            'name' => 'Ketua RT 02',
            'role' => 'rt',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('RT 02 / RW 07')
            ->assertSee($rt->name);

        $response = $this->post(route('register.store'), [
            'name' => 'Warga Baru',
            'email' => 'warga.baru@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'rt_id' => $rt->id,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'warga.baru@example.test',
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
    }

    public function test_registration_rejects_an_account_that_is_not_an_rt_leader(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Warga Baru',
            'email' => 'warga.baru@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'rt_id' => $resident->id,
        ]);

        $response->assertSessionHasErrors('rt_id');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'warga.baru@example.test']);
    }

    public function test_unassigned_resident_gets_guidance_instead_of_an_exception_page(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => null,
            'rw_number' => null,
        ]);

        $response = $this->actingAs($resident)
            ->from(route('dashboard'))
            ->post(route('resident.profile-change.store'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasErrors('profile');
        $this->assertDatabaseCount('pengajuan_perubahan_profil', 0);
    }

    public function test_unassigned_resident_can_update_profile_and_choose_a_registered_rt_without_approval(): void
    {
        $rt = Pengguna::factory()->create([
            'name' => 'Ketua RT 02',
            'role' => 'rt',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => null,
            'rw_number' => null,
        ]);

        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Simpan profil dan wilayah')
            ->assertSee('RT 02 / RW 07 — Ketua RT 02');

        $response = $this->from(route('dashboard'))
            ->patch(route('resident.profile.update'), [
                'name' => 'Resti',
                'email' => 'resti.updated@example.test',
                'nik' => '3174000000000001',
                'no_kk' => '3174000000000002',
                'status_tinggal' => 'Tetap',
                'phone' => '08123456789',
                'address' => 'Jl. Merdeka No. 10',
                'rt_id' => $rt->id,
            ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success', 'Profil dan wilayah RT/RW berhasil diperbarui.');
        $this->assertDatabaseHas('users', [
            'id' => $resident->id,
            'name' => 'Resti',
            'email' => 'resti.updated@example.test',
            'nik' => '3174000000000001',
            'no_kk' => '3174000000000002',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $this->assertDatabaseCount('pengajuan_perubahan_profil', 0);

        $resident->refresh();
        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Akun Anda belum memiliki wilayah RT/RW.')
            ->assertSee('Ajukan perubahan ke RT');
    }

    public function test_unassigned_resident_cannot_assign_themselves_to_a_non_rt_account(): void
    {
        $nonRt = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => null,
            'rw_number' => null,
        ]);

        $response = $this->actingAs($resident)
            ->from(route('dashboard'))
            ->patch(route('resident.profile.update'), [
                'name' => 'Resti',
                'email' => $resident->email,
                'rt_id' => $nonRt->id,
            ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasErrors('rt_id');
        $this->assertDatabaseHas('users', [
            'id' => $resident->id,
            'rt_number' => null,
            'rw_number' => null,
        ]);
    }

    public function test_resident_with_region_must_submit_profile_changes_for_approval(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);

        $directUpdate = $this->actingAs($resident)
            ->from(route('dashboard'))
            ->patch(route('resident.profile.update'), [
                'name' => 'Nama Langsung',
                'email' => $resident->email,
            ]);

        $directUpdate->assertRedirect(route('dashboard'));
        $directUpdate->assertSessionHasErrors('profile');
        $this->assertDatabaseHas('users', ['id' => $resident->id, 'name' => $resident->name]);

        $approvalRequest = $this->from(route('dashboard'))
            ->post(route('resident.profile-change.store'), [
                'name' => 'Nama Baru',
                'email' => $resident->email,
                'alasan' => 'Perbaikan nama profil',
            ]);

        $approvalRequest->assertRedirect(route('dashboard'));
        $approvalRequest->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pengajuan_perubahan_profil', [
            'pengguna_id' => $resident->id,
            'status' => 'pending',
        ]);
    }

    public function test_unassigned_resident_service_requests_return_friendly_errors(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => null,
            'rw_number' => null,
        ]);

        foreach (['resident.letters.store', 'resident.guests.store', 'resident.cases.store'] as $routeName) {
            $response = $this->actingAs($resident)
                ->from(route('dashboard'))
                ->post(route($routeName));

            $response->assertRedirect(route('dashboard'));
            $response->assertSessionHasErrors('wilayah');
        }
    }

    public function test_letter_form_collects_and_saves_details_for_each_letter_type(): void
    {
        $rt = Pengguna::factory()->create([
            'role' => 'rt',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);
        $response = $this->actingAs($resident)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('details[birth_place]');
        $response->assertSee('details[family_members]');
        $response->assertSee('details[monthly_income]');
        $response->assertSee('data-letter-fields="Lainnya"', false);

        $submissions = [
            [
                'Domisili',
                [
                    'residence_status' => 'Tetap',
                    'address' => 'Jl. Merdeka No. 10',
                    'since_date' => '2020-01-01',
                ],
            ],
            [
                'Pengantar KTP',
                [
                    'application_type' => 'Baru',
                    'nik' => '3174000000000001',
                    'no_kk' => '3174000000000002',
                    'birth_place' => 'Jakarta',
                    'birth_date' => '2000-01-02',
                    'gender' => 'Perempuan',
                    'religion' => 'Islam',
                    'marital_status' => 'Belum kawin',
                    'occupation' => 'Mahasiswa',
                    'address' => 'Jl. Merdeka No. 10',
                ],
            ],
            [
                'Pengantar KK',
                [
                    'application_type' => 'Baru',
                    'no_kk' => null,
                    'family_head_name' => 'Resti',
                    'family_members' => 'Resti, 3174000000000001, kepala keluarga',
                    'address' => 'Jl. Merdeka No. 10',
                ],
            ],
            [
                'Tidak Mampu',
                [
                    'occupation' => 'Pekerja lepas',
                    'monthly_income' => '1500000',
                    'dependents' => '2',
                    'explanation' => 'Penghasilan keluarga terbatas.',
                ],
            ],
            [
                'Lainnya',
                [
                    'other_type' => 'Surat pengantar beasiswa',
                    'description' => 'Diperlukan untuk pendaftaran beasiswa.',
                ],
            ],
        ];

        foreach ($submissions as [$type, $details]) {
            $response = $this->actingAs($resident)
                ->from(route('dashboard'))
                ->post(route('resident.letters.store'), [
                    'jenis_surat' => $type,
                    'keperluan' => 'Keperluan administrasi',
                    'details' => $details,
                ]);

            $response->assertRedirect(route('dashboard'));
                $sessionErrors = $response->getSession()->get('errors');
                $this->assertFalse($sessionErrors && $sessionErrors->any(), $type.': '.json_encode($sessionErrors ? $sessionErrors->all() : []));

            $letter = PermohonanSurat::query()
                ->where('pemohon_id', $resident->id)
                ->where('jenis_surat', $type)
                ->latest('id')
                ->firstOrFail();
            $this->assertSame($details, $letter->rincian);

            if ($type === 'Pengantar KTP') {
                $this->actingAs($rt)
                    ->get(route('dashboard'))
                    ->assertOk()
                    ->assertSee('Lihat data isian')
                    ->assertSee('Tempat lahir:')
                    ->assertSee('Jakarta');

                $letter->update([
                    'status' => 'approved',
                    'kode_verifikasi' => 'KTPTEST123456',
                ]);
                $this->actingAs($resident)
                    ->get(route('rw.letters.print', $letter))
                    ->assertOk()
                    ->assertSee('Data permohonan:')
                    ->assertSee('Tempat lahir')
                    ->assertSee('Jakarta');
            }
        }

        $this->assertDatabaseCount('permohonan_surat', 5);
    }

    public function test_ktp_letter_requires_valid_identity_fields(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => '02',
            'rw_number' => '07',
        ]);

        $response = $this->actingAs($resident)
            ->from(route('dashboard'))
            ->post(route('resident.letters.store'), [
                'jenis_surat' => 'Pengantar KTP',
                'keperluan' => 'Pembuatan KTP',
                'details' => [
                    'application_type' => 'Baru',
                    'nik' => '123',
                ],
            ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasErrors([
            'details.nik',
            'details.no_kk',
            'details.birth_place',
            'details.birth_date',
        ]);
        $this->assertDatabaseCount('permohonan_surat', 0);
    }

    public function test_admin_cannot_create_a_resident_without_a_region(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.members.store'), [
            'role' => 'warga',
            'name' => 'Warga Tanpa Wilayah',
            'email' => 'tanpa.wilayah@example.test',
        ]);

        $response->assertSessionHasErrors(['rt_number', 'rw_number']);
        $this->assertDatabaseMissing('users', ['email' => 'tanpa.wilayah@example.test']);
    }

    public function test_admin_can_assign_an_existing_unassigned_resident_and_restore_services(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin']);
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => null,
            'rw_number' => null,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.members.update', $resident), [
            'name' => $resident->name,
            'email' => $resident->email,
            'rt_number' => '01',
            'rw_number' => '01',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id' => $resident->id,
            'rt_number' => '01',
            'rw_number' => '01',
        ]);

        $resident->refresh();
        $dashboard = $this->actingAs($resident)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertDontSee('Pengajuan perubahan profil akan tersedia setelah administrator menetapkan wilayah RT/RW akun Anda.');
        $dashboard->assertSee('Ajukan perubahan ke RT');
    }

    public function test_unassigned_resident_dashboard_explains_that_area_assignment_is_required(): void
    {
        $resident = Pengguna::factory()->create([
            'role' => 'warga',
            'rt_number' => null,
            'rw_number' => null,
        ]);

        $response = $this->actingAs($resident)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Akun Anda belum memiliki wilayah RT/RW.');
        $response->assertSee('Simpan profil dan wilayah');
    }
}
