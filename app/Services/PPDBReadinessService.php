<?php

namespace App\Services;

use App\Models\PPDBDocument;
use App\Models\PPDBRegistration;

class PPDBReadinessService
{
    public function isReady(PPDBRegistration $registration): bool
    {
        return $this->missingRequirements($registration) === [];
    }

    /**
     * @return list<string>
     */
    public function missingRequirements(PPDBRegistration $registration): array
    {
        $registration->loadMissing(['payment', 'documents']);

        $missing = [];

        if ($registration->payment?->status !== 'lunas') {
            $missing[] = 'Pembayaran belum lunas.';
        }

        $validTypes = $registration->documents
            ->where('status', 'valid')
            ->pluck('type')
            ->all();

        foreach (PPDBDocument::REQUIRED_TYPES as $type) {
            if (! in_array($type, $validTypes, true)) {
                $missing[] = (PPDBDocument::TYPES[$type] ?? $type).' belum valid.';
            }
        }

        return $missing;
    }
}
