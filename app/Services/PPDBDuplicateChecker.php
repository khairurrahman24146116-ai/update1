<?php

namespace App\Services;

use App\Models\PPDBRegistration;
use App\Models\Student;

class PPDBDuplicateChecker
{
    /**
     * @return array{field: string, message: string}|null
     */
    public function findDuplicate(?int $waveId, ?string $nik, ?string $nisn, ?int $ignoreId = null): ?array
    {
        if ($waveId === null) {
            return null;
        }

        $base = PPDBRegistration::query()
            ->where('wave_id', $waveId)
            ->where('status', '!=', 'ditolak')
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId));

        $nik = trim((string) $nik);
        if ($nik !== '' && (clone $base)->where('nik', $nik)->exists()) {
            return [
                'field' => 'nik',
                'message' => 'NIK ini sudah terdaftar pada gelombang yang sama.',
            ];
        }

        $nisn = trim((string) $nisn);
        if ($nisn !== '' && (clone $base)->where('nisn', $nisn)->exists()) {
            return [
                'field' => 'nisn',
                'message' => 'NISN ini sudah terdaftar pada gelombang yang sama.',
            ];
        }

        return null;
    }

    public function existingStudentByNisn(?string $nisn): ?Student
    {
        $nisn = trim((string) $nisn);

        if ($nisn === '') {
            return null;
        }

        return Student::query()->where('nisn', $nisn)->first();
    }
}
