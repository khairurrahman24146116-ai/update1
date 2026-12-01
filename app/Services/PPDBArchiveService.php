<?php

namespace App\Services;

use App\Models\PPDBDocument;
use App\Models\PPDBRegistration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class PPDBArchiveService
{
    /**
     * Urutan & nama berkas di dalam ZIP. Nomor dipakai agar panitia mudah
     * memindahkan berkas berdasarkan jenisnya.
     *
     * @var array<string, array{order: string, slug: string, label: string}>
     */
    private const DOCUMENT_META = [
        'kartu_keluarga' => ['order' => '01', 'slug' => 'kartu-keluarga', 'label' => 'Kartu Keluarga'],
        'akte' => ['order' => '02', 'slug' => 'akte-lahir', 'label' => 'Akte Kelahiran'],
        'surat_aktif' => ['order' => '04', 'slug' => 'surat-aktif', 'label' => 'Surat Keterangan Aktif'],
    ];

    private const PHOTO_ORDER = '03';

    private const PAYMENT_ORDER = '05';

    /**
     * @var list<string>
     */
    private const SAFE_EXTENSIONS = [
        'pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'txt', 'doc', 'docx', 'xls', 'xlsx',
    ];

    /**
     * Daftar seluruh berkas pendaftar beserta metadata untuk UI dan ZIP.
     *
     * @return list<array<string, mixed>>
     */
    public function files(PPDBRegistration $registration): array
    {
        $registration->loadMissing(['documents', 'payment']);

        /** @var Collection<int, PPDBDocument> $documents */
        $documents = $registration->getRelation('documents');

        $items = [];
        $items[] = $this->photoItem($registration);

        $known = array_keys(self::DOCUMENT_META);
        foreach (self::DOCUMENT_META as $type => $meta) {
            $items[] = $this->documentItem($registration, $type, $meta);
        }

        $extra = $documents
            ->filter(fn (PPDBDocument $document): bool => ! in_array($document->type, $known, true));

        foreach ($extra->values() as $index => $document) {
            $order = (string) (6 + $index);
            $items[] = $this->documentItem($registration, $document->type, [
                'order' => str_pad($order, 2, '0', STR_PAD_LEFT),
                'slug' => Str::slug(str_replace('_', '-', $document->type)) ?: 'dokumen',
                'label' => $document->typeLabel(),
            ], $document);
        }

        $items[] = $this->paymentItem($registration);

        usort($items, fn (array $a, array $b): int => strcmp((string) $a['order'], (string) $b['order']));

        return $items;
    }

    /**
     * Nama folder/ZIP pendaftar: {nomor}_{nama-slug}.
     */
    public function folderName(PPDBRegistration $registration): string
    {
        $number = $this->sanitizeSegment((string) ($registration->registration_number ?: 'pendaftar-'.$registration->id));
        $name = Str::slug((string) $registration->name);

        if ($name === '') {
            $name = 'pendaftar-'.$registration->id;
        }

        return $number.'_'.$name;
    }

    public function zipFileName(PPDBRegistration $registration): string
    {
        return $this->folderName($registration).'.zip';
    }

    public function bulkZipFileName(): string
    {
        return 'ppdb-berkas-'.now()->format('Ymd-His').'.zip';
    }

    /**
     * Bangun ZIP ke file sementara. Mengembalikan path absolut siap diunduh.
     *
     * @param  Collection<int, PPDBRegistration>  $registrations
     */
    public function build(Collection $registrations, bool $nested): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip (ZipArchive) tidak tersedia di server.');
        }

        $directory = storage_path('app/tmp');
        File::ensureDirectoryExists($directory);

        $path = $directory.DIRECTORY_SEPARATOR.'ppdb-'.Str::random(24).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat file ZIP sementara.');
        }

        try {
            foreach ($registrations as $registration) {
                $prefix = $nested ? $this->folderName($registration).'/' : '';
                $missing = [];

                foreach ($this->files($registration) as $file) {
                    if (! $file['exists']) {
                        $missing[] = $file['label'].': '.($file['missing_reason'] ?? 'berkas tidak tersedia');

                        continue;
                    }

                    $absolute = Storage::disk((string) $file['disk'])->path((string) $file['path']);
                    if (! $zip->addFile($absolute, $prefix.$file['file_name'])) {
                        $missing[] = $file['label'].': gagal ditambahkan ke ZIP';
                    }
                }

                $zip->addFromString($prefix.'data-pendaftar.txt', $this->registrationSummary($registration));

                if ($missing !== []) {
                    $zip->addFromString(
                        $prefix.'_berkas-hilang.txt',
                        'Berkas berikut dilewati saat membuat ZIP:'.PHP_EOL.PHP_EOL
                        .implode(PHP_EOL, array_map(fn (string $line): string => '- '.$line, $missing)).PHP_EOL
                    );
                }
            }
        } finally {
            $zip->close();
        }

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function photoItem(PPDBRegistration $registration): array
    {
        $resolved = $this->resolveFile($registration->photo_path);
        $extension = $this->extensionFor(null, $registration->photo_path, 'jpg');
        $uploadedAt = null;

        if ($resolved['exists']) {
            $uploadedAt = Carbon::createFromTimestamp(
                Storage::disk((string) $resolved['disk'])->lastModified((string) $registration->photo_path)
            );
        }

        return [
            'key' => 'photo',
            'kind' => 'photo',
            'type' => null,
            'order' => self::PHOTO_ORDER,
            'label' => 'Pas Foto',
            'file_name' => self::PHOTO_ORDER.'-pas-foto.'.$extension,
            'original_name' => $registration->photo_path ? basename($registration->photo_path) : null,
            'size' => $resolved['size'],
            'mime' => $resolved['mime'],
            'uploaded_at' => $uploadedAt?->toIso8601String(),
            'status' => null,
            'status_label' => null,
            'note' => null,
            'exists' => $resolved['exists'],
            'missing_reason' => $resolved['reason'],
            'disk' => $resolved['disk'],
            'path' => $registration->photo_path,
        ];
    }

    /**
     * @param  array{order: string, slug: string, label: string}  $meta
     * @return array<string, mixed>
     */
    private function documentItem(PPDBRegistration $registration, string $type, array $meta, ?PPDBDocument $document = null): array
    {
        $document ??= $registration->getRelation('documents')?->firstWhere('type', $type);

        $path = $document?->file_path;
        $resolved = $this->resolveFile($path);
        $extension = $this->extensionFor($document?->original_name, $path, 'pdf');

        return [
            'key' => 'document:'.$type,
            'kind' => 'document',
            'type' => $type,
            'order' => $meta['order'],
            'label' => $meta['label'],
            'file_name' => $meta['order'].'-'.$meta['slug'].'.'.$extension,
            'original_name' => $document?->original_name,
            'size' => $resolved['size'] ?? $document?->file_size,
            'mime' => $resolved['mime'] ?? $document?->mime_type,
            'uploaded_at' => $document?->uploaded_at?->toIso8601String(),
            'status' => $document?->status,
            'status_label' => $document?->status ? $document->statusLabel() : null,
            'note' => $document?->note,
            'exists' => $resolved['exists'],
            'missing_reason' => $resolved['reason'],
            'disk' => $resolved['disk'],
            'path' => $path,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentItem(PPDBRegistration $registration): array
    {
        $payment = $registration->getRelation('payment');
        $path = $payment?->proof_path;
        $resolved = $this->resolveFile($path);
        $extension = $this->extensionFor($payment?->proof_original_name, $path, 'jpg');

        return [
            'key' => 'payment',
            'kind' => 'payment',
            'type' => null,
            'order' => self::PAYMENT_ORDER,
            'label' => 'Bukti Pembayaran',
            'file_name' => self::PAYMENT_ORDER.'-bukti-pembayaran.'.$extension,
            'original_name' => $payment?->proof_original_name,
            'size' => $resolved['size'] ?? $payment?->proof_size,
            'mime' => $resolved['mime'] ?? $payment?->proof_mime_type,
            'uploaded_at' => $payment?->proof_uploaded_at?->toIso8601String(),
            'status' => $payment?->status,
            'status_label' => $payment?->status ? $payment->statusLabel() : null,
            'note' => $payment?->note,
            'exists' => $resolved['exists'],
            'missing_reason' => $resolved['reason'],
            'disk' => $resolved['disk'],
            'path' => $path,
        ];
    }

    /**
     * @return array{exists: bool, disk: ?string, size: ?int, mime: ?string, reason: ?string}
     */
    private function resolveFile(?string $path): array
    {
        if (! is_string($path) || trim($path) === '') {
            return ['exists' => false, 'disk' => null, 'size' => null, 'mime' => null, 'reason' => 'belum diunggah'];
        }

        foreach (['local', 'public'] as $disk) {
            if (! Storage::disk($disk)->exists($path)) {
                continue;
            }

            return [
                'exists' => true,
                'disk' => $disk,
                'size' => Storage::disk($disk)->size($path),
                'mime' => Storage::disk($disk)->mimeType($path) ?: null,
                'reason' => null,
            ];
        }

        return ['exists' => false, 'disk' => null, 'size' => null, 'mime' => null, 'reason' => 'file tidak ditemukan di penyimpanan'];
    }

    private function extensionFor(?string $originalName, ?string $path, string $fallback): string
    {
        $candidates = [];

        if ($originalName) {
            $candidates[] = pathinfo($originalName, PATHINFO_EXTENSION);
        }
        if ($path) {
            $candidates[] = pathinfo($path, PATHINFO_EXTENSION);
        }

        foreach ($candidates as $candidate) {
            $extension = strtolower(trim((string) $candidate, '. '));

            if ($extension !== '' && in_array($extension, self::SAFE_EXTENSIONS, true)) {
                return $extension;
            }
        }

        return $fallback;
    }

    private function sanitizeSegment(string $value): string
    {
        $value = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $value), '-');

        return $value !== '' ? $value : 'pendaftar';
    }

    private function registrationSummary(PPDBRegistration $registration): string
    {
        return implode(PHP_EOL, [
            'DATA PENDAFTAR PPDB',
            '===================',
            'Nomor Pendaftaran : '.($registration->registration_number ?: '-'),
            'Nama              : '.($registration->name ?: '-'),
            'NIK               : '.($registration->nik ?: '-'),
            'NISN              : '.($registration->nisn ?: '-'),
            'Jenis Kelamin     : '.($registration->gender ?: '-'),
            'Asal Sekolah      : '.($registration->origin_school_name ?: '-'),
            'Jenjang           : '.$registration->jenjangLabel(),
            'Gelombang         : '.($registration->wave?->name ?: '-'),
            'Status Pendaftaran: '.$registration->statusLabel(),
            'Sumber            : '.($registration->source ?: '-'),
            'Dibuat            : '.($registration->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB' ?: '-'),
            'Dibuat oleh sistem PPDB Dayah Madani Al-Aziziyah.',
        ]).PHP_EOL;
    }
}
