<?php

namespace Tests\Feature;

use App\Models\PPDBDocument;
use App\Models\PPDBRegistration;
use App\Models\PPDBSetting;
use App\Models\PPDBWave;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PPDBRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function wave(): PPDBWave
    {
        return PPDBWave::create([
            'name' => 'Gelombang 1 2026',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => 'buka',
            'is_public' => true,
        ]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'jenjang' => 'sma',
            'name' => 'Ahmad Santri',
            'nik' => '1101010101010101',
            'gender' => 'L',
            'birth_place' => 'Banda Aceh',
            'birth_date' => '2010-01-01',
            'nationality' => 'Indonesia',
            'child_order' => 1,
            'sibling_count' => 2,
            'orphan_status' => 'Bukan Yatim',
            'daily_language' => 'Bahasa Indonesia',
            'address' => 'Jl. Dayah No. 1',
            'village' => 'Lampeuneurut',
            'district' => 'Darul Imarah',
            'city' => 'Aceh Besar',
            'province' => 'Aceh',
            'origin_school_name' => 'SDN 1 Banda Aceh',
            'father_family_card' => '1101010101010101',
            'father_name' => 'Ayah Ahmad',
            'mother_family_card' => '1101010101010102',
            'mother_name' => 'Ibu Ahmad',
            'financier_name' => 'Ayah Ahmad',
            'financier_relation' => 'Ayah',
            'emergency_name' => 'Paman Ahmad',
            'emergency_relation' => 'Paman',
            'emergency_phone' => '081234567890',
            'guardian_name' => 'Wali Ahmad',
            'guardian_relation' => 'Paman',
            'blood_type' => 'O',
            'declarant_name' => 'Ayah Ahmad',
            'consent' => '1',
        ], $over);
    }

    public function test_public_store_creates_registration_with_number(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $res = $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ));

        $res->assertCreated()->assertJsonPath('status', 'pending');
        $this->assertNotEmpty($res->json('registration_number'));
        $this->assertDatabaseHas('p_p_d_b_registrations', [
            'wave_id' => $wave->id,
            'nik' => '1101010101010101',
            'status' => 'pending',
        ]);

        $registration = PPDBRegistration::firstOrFail();
        $this->assertNotNull($registration->photo_path);
        Storage::disk('local')->assertExists($registration->photo_path);
    }

    public function test_photo_download_requires_authentication_and_permission(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ))->assertCreated();

        $registration = PPDBRegistration::firstOrFail();
        $url = "/api/ppdb-registrations/{$registration->id}/photo";

        $this->getJson($url)->assertUnauthorized();

        $guru = User::factory()->create(['role' => User::ROLE_GURU]);
        $this->actingAs($guru)->get($url)->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);
        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_public_store_rejects_invalid_nik(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $res = $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id, 'nik' => '123']),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ));

        $res->assertUnprocessable();
        $this->assertDatabaseCount('p_p_d_b_registrations', 0);
    }

    public function test_public_store_rejects_closed_wave(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $wave->update(['status' => 'tutup']);

        $res = $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ));

        $res->assertStatus(422);
        $this->assertDatabaseCount('p_p_d_b_registrations', 0);
    }

    public function test_salafiyah_requires_female_gender(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id, 'jenjang' => 'salafiyah', 'gender' => 'L']),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ))->assertUnprocessable();

        $this->assertDatabaseCount('p_p_d_b_registrations', 0);

        $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id, 'jenjang' => 'salafiyah', 'gender' => 'P']),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ))->assertCreated();

        $this->assertDatabaseHas('p_p_d_b_registrations', [
            'wave_id' => $wave->id,
            'jenjang' => 'salafiyah',
            'gender' => 'P',
        ]);
    }

    private function registration(PPDBWave $wave, array $over = []): PPDBRegistration
    {
        return PPDBRegistration::create(array_merge([
            'wave_id' => $wave->id,
            'registration_number' => 'PPDB-2026-001-0001',
            'jenjang' => 'sma',
            'name' => 'Ahmad Santri',
            'nik' => '1101010101010101',
            'status' => 'pending',
        ], $over));
    }

    public function test_public_can_check_status_with_registration_number_and_nik(): void
    {
        $wave = $this->wave();
        $registration = $this->registration($wave, ['status' => 'diterima']);

        $this->postJson('/api/ppdb-registrations/check-status', [
            'registration_number' => $registration->registration_number,
            'nik' => $registration->nik,
        ])
            ->assertOk()
            ->assertJsonPath('registration_number', $registration->registration_number)
            ->assertJsonPath('status', 'diterima')
            ->assertJsonPath('status_label', 'Diterima')
            ->assertJsonPath('jenjang_label', 'Pendaftaran SMA')
            ->assertJsonStructure(['payment', 'documents', 'is_ready_for_test', 'missing_requirements']);
    }

    public function test_public_status_check_requires_both_identifiers(): void
    {
        $this->postJson('/api/ppdb-registrations/check-status', [
            'registration_number' => 'PPDB-2026-001-0001',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nik']);
    }

    public function test_public_status_check_rejects_unknown_registration(): void
    {
        $this->postJson('/api/ppdb-registrations/check-status', [
            'registration_number' => 'PPDB-TIDAK-ADA',
            'nik' => '1101010101010101',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.registration_number.0', 'Data tidak ditemukan.');
    }

    public function test_public_status_check_requires_both_identifiers_to_match(): void
    {
        $wave = $this->wave();
        $this->registration($wave, [
            'registration_number' => 'PPDB-2026-001-0001',
            'nik' => '1101010101010101',
        ]);

        $this->postJson('/api/ppdb-registrations/check-status', [
            'registration_number' => 'PPDB-2026-001-0001',
            'nik' => '1101010101010199',
        ])->assertUnprocessable();
    }

    public function test_public_announcements_only_lists_accepted_registrations(): void
    {
        $wave = $this->wave();
        $this->registration($wave, ['status' => 'diterima', 'name' => 'Diterima Satu']);
        $this->registration($wave, ['status' => 'pending', 'name' => 'Pending Dua', 'nik' => '1101010101010102', 'registration_number' => 'PPDB-2026-001-0002']);

        $this->getJson('/api/ppdb-registrations/public-announcements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Diterima Satu')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_public_announcements_can_filter_by_jenjang(): void
    {
        $wave = $this->wave();
        $this->registration($wave, ['status' => 'diterima', 'jenjang' => 'sma', 'name' => 'SMA Satu']);
        $this->registration($wave, ['status' => 'diterima', 'jenjang' => 'smp', 'name' => 'SMP Dua', 'nik' => '1101010101010102', 'registration_number' => 'PPDB-2026-001-0002']);

        $this->getJson('/api/ppdb-registrations/public-announcements?jenjang=smp')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenjang', 'smp');
    }

    public function test_admin_can_download_registration_pdf(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ))->assertCreated();

        $registration = PPDBRegistration::firstOrFail();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $response = $this->actingAs($admin)->get("/api/ppdb-registrations/{$registration->id}/pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_admin_can_download_registration_recap_pdf(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ))->assertCreated();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $response = $this->actingAs($admin)->get('/api/ppdb-registrations/pdf?wave_id='.$wave->id.'&jenjang=sma');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_ppdb_pdf_requires_export_permission(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 400)]
        ))->assertCreated();

        $registration = PPDBRegistration::firstOrFail();
        $guru = User::factory()->create(['role' => User::ROLE_GURU]);

        $this->actingAs($guru)->get("/api/ppdb-registrations/{$registration->id}/pdf")->assertForbidden();
        $this->actingAs($guru)->get('/api/ppdb-registrations/pdf')->assertForbidden();
    }

    public function test_public_store_rejects_wrong_photo_type(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $res = $this->post('/api/ppdb-registrations', array_merge(
            $this->payload(['wave_id' => $wave->id]),
            ['photo' => UploadedFile::fake()->create('dok.pdf', 100, 'application/pdf')]
        ));

        $res->assertUnprocessable();
        $this->assertDatabaseCount('p_p_d_b_registrations', 0);
    }

    public function test_gate_diterima_requires_payment_lunas_and_documents_valid(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $reg = $this->registration($wave, ['status' => 'pending']);

        $this->actingAs($admin)
            ->putJson('/api/ppdb-registrations/'.$reg->id, ['status' => 'diterima', 'notes' => 'ok'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $reg->payment()->create(['status' => 'lunas', 'amount' => 100000, 'method' => 'transfer']);
        foreach (PPDBDocument::REQUIRED_TYPES as $type) {
            $reg->documents()->create(['type' => $type, 'status' => 'valid']);
        }

        $this->actingAs($admin)
            ->putJson('/api/ppdb-registrations/'.$reg->id, ['status' => 'diterima', 'notes' => 'ok'])
            ->assertOk()
            ->assertJsonPath('status', 'diterima');
    }

    public function test_duplicate_nik_is_blocked_within_same_active_wave(): void
    {
        Storage::fake('local');
        $wave = $this->wave();

        $this->post('/api/ppdb-registrations', array_merge($this->payload(['wave_id' => $wave->id]), [
            'photo' => UploadedFile::fake()->image('foto.jpg', 300, 400),
        ]))->assertCreated();

        $this->postJson('/api/ppdb-registrations', $this->payload([
            'wave_id' => $wave->id,
            'name' => 'Duplikat',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nik']);
    }

    public function test_existing_student_nisn_requires_confirmation_warning(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        Student::factory()->create(['nisn' => '0012345678', 'name' => 'Santri Lama']);

        $payload = $this->payload(['wave_id' => $wave->id, 'nisn' => '0012345678']);

        $this->postJson('/api/ppdb-registrations', $payload)
            ->assertStatus(409)
            ->assertJsonPath('requires_confirmation', true);

        $this->postJson('/api/ppdb-registrations', array_merge($payload, ['confirm_existing_student' => true]))
            ->assertCreated();
    }

    public function test_offline_toggle_blocks_offline_create_but_public_store_still_works(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);
        PPDBSetting::current()->update(['offline_enabled' => false]);

        $this->actingAs($admin)
            ->postJson('/api/ppdb-registrations/offline', $this->payload(['wave_id' => $wave->id]))
            ->assertUnprocessable();

        $this->post('/api/ppdb-registrations', array_merge($this->payload(['wave_id' => $wave->id]), [
            'photo' => UploadedFile::fake()->image('foto.jpg', 300, 400),
        ]))->assertCreated();
    }

    public function test_public_follow_up_upload_is_rate_limited(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $reg = $this->registration($wave);

        RateLimiter::clear('ppdb-follow-up:127.0.0.1');

        for ($i = 0; $i < 10; $i++) {
            $res = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
                ->post('/api/ppdb-registrations/follow-up-document', [
                    'registration_number' => $reg->registration_number,
                    'nik' => $reg->nik,
                    'type' => 'akte',
                    'file' => UploadedFile::fake()->create('akte.pdf', 100, 'application/pdf'),
                ]);

            $this->assertNotSame(429, $res->status(), 'Unexpected rate limit at attempt '.($i + 1));
        }

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post('/api/ppdb-registrations/follow-up-document', [
                'registration_number' => $reg->registration_number,
                'nik' => $reg->nik,
                'type' => 'akte',
                'file' => UploadedFile::fake()->create('akte.pdf', 100, 'application/pdf'),
            ])->assertStatus(429);
    }

    public function test_admin_can_edit_registration_data(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $registration = $this->registration($wave);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $payload = $this->payload([
            'wave_id' => $wave->id,
            'name' => 'Nama Diperbarui',
            'phone' => '081200000000',
            'address' => 'Jl. Baru No. 2',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->putJson("/api/ppdb-registrations/{$registration->id}", $payload)
            ->assertOk()
            ->assertJsonPath('name', 'Nama Diperbarui')
            ->assertJsonPath('address', 'Jl. Baru No. 2');

        $this->assertDatabaseHas('p_p_d_b_registrations', [
            'id' => $registration->id,
            'name' => 'Nama Diperbarui',
            'phone' => '081200000000',
            'address' => 'Jl. Baru No. 2',
        ]);
    }

    public function test_admin_can_change_registration_number(): void
    {
        $wave = $this->wave();
        $registration = $this->registration($wave);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $this->actingAs($admin)
            ->putJson("/api/ppdb-registrations/{$registration->id}", $this->payload([
                'wave_id' => $wave->id,
                'registration_number' => 'ppdb-2026-001-0099',
            ]))
            ->assertOk()
            ->assertJsonPath('registration_number', 'PPDB-2026-001-0099');

        $this->assertDatabaseHas('p_p_d_b_registrations', [
            'id' => $registration->id,
            'registration_number' => 'PPDB-2026-001-0099',
        ]);
    }

    public function test_registration_number_must_be_unique_when_edited(): void
    {
        $wave = $this->wave();
        $this->registration($wave, ['registration_number' => 'PPDB-2026-001-0001']);
        $other = $this->registration($wave, [
            'registration_number' => 'PPDB-2026-001-0002',
            'nik' => '1101010101010102',
            'name' => 'Santri Kedua',
        ]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $this->actingAs($admin)
            ->putJson("/api/ppdb-registrations/{$other->id}", $this->payload([
                'wave_id' => $wave->id,
                'nik' => '1101010101010102',
                'registration_number' => 'PPDB-2026-001-0001',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('registration_number');

        $this->assertDatabaseHas('p_p_d_b_registrations', [
            'id' => $other->id,
            'registration_number' => 'PPDB-2026-001-0002',
        ]);
    }

    public function test_registration_number_can_be_reused_after_previous_registration_deleted(): void
    {
        $wave = $this->wave();
        $deleted = $this->registration($wave, ['registration_number' => 'PPDB-2026-001-0001']);
        $other = $this->registration($wave, [
            'registration_number' => 'PPDB-2026-001-0002',
            'nik' => '1101010101010102',
            'name' => 'Santri Kedua',
        ]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);

        $this->actingAs($admin)
            ->deleteJson("/api/ppdb-registrations/{$deleted->id}")
            ->assertNoContent();

        $this->actingAs($admin)
            ->putJson("/api/ppdb-registrations/{$other->id}", $this->payload([
                'wave_id' => $wave->id,
                'nik' => '1101010101010102',
                'registration_number' => 'PPDB-2026-001-0001',
            ]))
            ->assertOk()
            ->assertJsonPath('registration_number', 'PPDB-2026-001-0001');

        $this->assertSoftDeleted($deleted);
        $this->assertDatabaseHas('p_p_d_b_registrations', [
            'id' => $other->id,
            'registration_number' => 'PPDB-2026-001-0001',
        ]);
    }

    public function test_admin_can_delete_registration_and_its_files(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $registration = $this->registration($wave);

        Storage::disk('local')->put('ppdb/photos/hapus.jpg', 'foto');
        $registration->update(['photo_path' => 'ppdb/photos/hapus.jpg']);

        $documentPath = 'ppdb/documents/'.$registration->id.'/akte.pdf';
        Storage::disk('local')->put($documentPath, 'akte');
        $registration->documents()->create([
            'type' => 'akte',
            'status' => 'diunggah',
            'file_path' => $documentPath,
        ]);

        $proofPath = 'ppdb/payments/'.$registration->id.'-hapus.png';
        Storage::disk('local')->put($proofPath, 'bukti');
        $registration->payment()->create([
            'status' => 'menunggu_verifikasi',
            'proof_path' => $proofPath,
        ]);

        $guru = User::factory()->create(['role' => User::ROLE_GURU]);
        $this->actingAs($guru)
            ->deleteJson("/api/ppdb-registrations/{$registration->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('p_p_d_b_registrations', ['id' => $registration->id]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);
        $this->actingAs($admin)
            ->deleteJson("/api/ppdb-registrations/{$registration->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('p_p_d_b_registrations', ['id' => $registration->id]);
        $this->assertDatabaseMissing('ppdb_documents', ['registration_id' => $registration->id]);
        $this->assertDatabaseMissing('ppdb_payments', ['registration_id' => $registration->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'ppdb_registration.delete',
            'target_type' => PPDBRegistration::class,
            'target_id' => $registration->id,
        ]);

        Storage::disk('local')->assertMissing('ppdb/photos/hapus.jpg');
        Storage::disk('local')->assertMissing($documentPath);
        Storage::disk('local')->assertMissing($proofPath);
    }

    public function test_delete_succeeds_when_physical_files_are_already_missing(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $registration = $this->registration($wave);

        $registration->update(['photo_path' => 'ppdb/photos/tidak-ada.jpg']);
        $registration->documents()->create([
            'type' => 'akte',
            'status' => 'diunggah',
            'file_path' => 'ppdb/documents/tidak-ada.pdf',
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);
        $this->actingAs($admin)
            ->deleteJson("/api/ppdb-registrations/{$registration->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('p_p_d_b_registrations', ['id' => $registration->id]);
    }

    public function test_soft_deleted_registration_is_hidden_from_admin_and_public(): void
    {
        Storage::fake('local');
        $wave = $this->wave();
        $registration = $this->registration($wave);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);
        $this->actingAs($admin)
            ->deleteJson("/api/ppdb-registrations/{$registration->id}")
            ->assertNoContent();

        $this->actingAs($admin)
            ->getJson('/api/ppdb-registrations')
            ->assertOk()
            ->assertJsonMissing(['id' => $registration->id]);

        $this->actingAs($admin)
            ->getJson("/api/ppdb-registrations/{$registration->id}")
            ->assertNotFound();

        $this->postJson('/api/ppdb-registrations/check-status', [
            'registration_number' => $registration->registration_number,
            'nik' => $registration->nik,
        ])->assertStatus(422);
    }
}
