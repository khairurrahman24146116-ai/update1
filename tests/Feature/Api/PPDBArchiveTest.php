<?php

namespace Tests\Feature\Api;

use App\Models\PPDBRegistration;
use App\Models\PPDBWave;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PPDBArchiveTest extends TestCase
{
    use RefreshDatabase;

    private ?PPDBWave $wave = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function wave(): PPDBWave
    {
        return $this->wave ??= PPDBWave::create([
            'name' => 'Gelombang Uji 2026',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => 'buka',
            'is_public' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function registration(array $overrides = []): PPDBRegistration
    {
        return PPDBRegistration::create(array_merge([
            'wave_id' => $this->wave()->id,
            'jenjang' => 'sma',
            'registration_number' => 'PPDB-TEST-0001',
            'name' => 'Budi Santoso',
            'nik' => '1101010101010101',
            'status' => 'pending',
            'source' => 'online',
            'origin_school_name' => 'SMP Negeri 1 Banda Aceh',
        ], $overrides));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN_UTAMA]);
    }

    private function attachDocument(PPDBRegistration $registration, string $type, string $originalName, ?string $diskPath = null): void
    {
        $path = $diskPath ?? 'ppdb/documents/'.$registration->id.'/'.$type.'.'.pathinfo($originalName, PATHINFO_EXTENSION);
        Storage::disk('local')->put($path, 'dummy-'.$type);

        $registration->documents()->create([
            'type' => $type,
            'status' => 'diunggah',
            'file_path' => $path,
            'original_name' => $originalName,
            'mime_type' => 'application/pdf',
            'file_size' => strlen('dummy-'.$type),
            'uploaded_at' => now(),
        ]);
    }

    private function attachPaymentProof(PPDBRegistration $registration, string $originalName = 'bukti-transfer.png'): void
    {
        $path = 'ppdb/payments/'.$registration->id.'-proof.png';
        Storage::disk('local')->put($path, 'dummy-proof');

        $registration->payment()->create([
            'method' => 'transfer',
            'status' => 'menunggu_verifikasi',
            'amount' => 150000,
            'proof_path' => $path,
            'proof_original_name' => $originalName,
            'proof_mime_type' => 'image/png',
            'proof_size' => 11,
            'proof_uploaded_at' => now(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function zipEntries(string $path): array
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true, 'ZIP tidak dapat dibuka');

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = (string) $zip->getNameIndex($i);
        }

        $zip->close();

        return $entries;
    }

    private function zipContents(string $path, string $entry): string
    {
        $zip = new ZipArchive;
        $zip->open($path);
        $contents = (string) $zip->getFromName($entry);
        $zip->close();

        return $contents;
    }

    private function downloadedZipPath($response): string
    {
        return $response->baseResponse->getFile()->getPathname();
    }

    public function test_admin_can_download_single_registration_zip_with_clear_file_names(): void
    {
        $registration = $this->registration();

        Storage::disk('local')->put('ppdb/photos/foto.jpg', 'dummy-photo');
        $registration->update(['photo_path' => 'ppdb/photos/foto.jpg']);

        $this->attachDocument($registration, 'kartu_keluarga', 'KK Asli.pdf');
        $this->attachDocument($registration, 'akte', 'Akte Lahir.pdf');
        $this->attachDocument($registration, 'surat_aktif', 'Surat Aktif.pdf');
        $this->attachPaymentProof($registration);

        $response = $this->actingAs($this->admin())
            ->get("/api/ppdb-registrations/{$registration->id}/zip");

        $response->assertOk()->assertDownload('PPDB-TEST-0001_budi-santoso.zip');

        $entries = $this->zipEntries($this->downloadedZipPath($response));

        $this->assertContains('01-kartu-keluarga.pdf', $entries);
        $this->assertContains('02-akte-lahir.pdf', $entries);
        $this->assertContains('03-pas-foto.jpg', $entries);
        $this->assertContains('04-surat-aktif.pdf', $entries);
        $this->assertContains('05-bukti-pembayaran.png', $entries);
        $this->assertContains('data-pendaftar.txt', $entries);

        $summary = $this->zipContents($this->downloadedZipPath($response), 'data-pendaftar.txt');
        $this->assertStringContainsString('Budi Santoso', $summary);
        $this->assertStringContainsString('PPDB-TEST-0001', $summary);
        $this->assertStringContainsString('1101010101010101', $summary);
    }

    public function test_zip_skips_missing_files_and_records_them_in_a_note(): void
    {
        $registration = $this->registration();
        $this->attachDocument($registration, 'akte', 'Akte Hilang.pdf', 'ppdb/documents/'.$registration->id.'/hilang.pdf');
        Storage::disk('local')->delete('ppdb/documents/'.$registration->id.'/hilang.pdf');

        $response = $this->actingAs($this->admin())
            ->get("/api/ppdb-registrations/{$registration->id}/zip");

        $response->assertOk();

        $entries = $this->zipEntries($this->downloadedZipPath($response));
        $this->assertContains('_berkas-hilang.txt', $entries);
        $this->assertNotContains('02-akte-lahir.pdf', $entries);

        $note = $this->zipContents($this->downloadedZipPath($response), '_berkas-hilang.txt');
        $this->assertStringContainsString('Akte Kelahiran', $note);
        $this->assertStringContainsString('tidak ditemukan', $note);
    }

    public function test_bulk_zip_nests_one_folder_per_registration(): void
    {
        $first = $this->registration();
        $second = $this->registration([
            'registration_number' => 'PPDB-TEST-0002',
            'name' => 'Siti Aminah',
            'nik' => '1101010101010102',
        ]);

        $this->attachDocument($first, 'kartu_keluarga', 'KK.pdf');
        $this->attachDocument($second, 'kartu_keluarga', 'KK.pdf');

        $response = $this->actingAs($this->admin())
            ->post('/api/ppdb-registrations/zip', ['ids' => [$first->id, $second->id]]);

        $response->assertOk();
        $this->assertStringContainsString('.zip', (string) $response->headers->get('content-disposition'));

        $entries = $this->zipEntries($this->downloadedZipPath($response));

        $this->assertContains('PPDB-TEST-0001_budi-santoso/01-kartu-keluarga.pdf', $entries);
        $this->assertContains('PPDB-TEST-0001_budi-santoso/data-pendaftar.txt', $entries);
        $this->assertContains('PPDB-TEST-0002_siti-aminah/01-kartu-keluarga.pdf', $entries);
        $this->assertContains('PPDB-TEST-0002_siti-aminah/data-pendaftar.txt', $entries);
    }

    public function test_bulk_zip_rejects_more_than_the_limit(): void
    {
        config(['ppdb.zip_max_registrations' => 2]);

        $ids = [];
        foreach ([1, 2, 3] as $index) {
            $registration = $this->registration([
                'registration_number' => 'PPDB-TEST-000'.$index,
                'name' => 'Pendaftar '.$index,
                'nik' => '110101010101010'.$index,
            ]);
            $ids[] = $registration->id;
        }

        $response = $this->actingAs($this->admin())
            ->postJson('/api/ppdb-registrations/zip', ['ids' => $ids]);

        $response->assertStatus(422);
        $this->assertStringContainsString('Maksimal 2 pendaftar', (string) $response->json('errors.ids.0'));
    }

    public function test_file_and_zip_routes_require_ppdb_permission(): void
    {
        $registration = $this->registration();
        Storage::disk('local')->put('ppdb/photos/foto.jpg', 'dummy-photo');
        $registration->update(['photo_path' => 'ppdb/photos/foto.jpg']);

        $this->getJson("/api/ppdb-registrations/{$registration->id}/files/photo")->assertUnauthorized();
        $this->getJson("/api/ppdb-registrations/{$registration->id}/zip")->assertUnauthorized();

        $guru = User::factory()->create(['role' => User::ROLE_GURU]);
        $this->actingAs($guru)->get("/api/ppdb-registrations/{$registration->id}/files/photo")->assertForbidden();
        $this->actingAs($guru)->get("/api/ppdb-registrations/{$registration->id}/zip")->assertForbidden();

        $this->actingAs($this->admin())
            ->get("/api/ppdb-registrations/{$registration->id}/files/photo")
            ->assertOk();
    }

    public function test_detail_includes_file_list_with_size_and_type(): void
    {
        $registration = $this->registration();
        $this->attachDocument($registration, 'kartu_keluarga', 'KK.pdf', diskPath: 'ppdb/documents/'.$registration->id.'/kk.pdf');

        $response = $this->actingAs($this->admin())
            ->getJson("/api/ppdb-registrations/{$registration->id}");

        $response->assertOk();

        $files = collect($response->json('files'));
        $kk = $files->firstWhere('type', 'kartu_keluarga');

        $this->assertNotNull($kk);
        $this->assertSame('Kartu Keluarga', $kk['label']);
        $this->assertTrue($kk['exists']);
        $this->assertSame('KK.pdf', $kk['original_name']);
        $this->assertSame(20, $kk['size']);
        $this->assertSame('01-kartu-keluarga.pdf', $kk['file_name']);
        $this->assertArrayNotHasKey('path', $kk);
        $this->assertArrayNotHasKey('disk', $kk);
    }
}
