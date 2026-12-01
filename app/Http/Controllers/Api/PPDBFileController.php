<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PPDBRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PPDBFileController extends Controller
{
    public function photo(Request $request, PPDBRegistration $ppdbRegistration): BinaryFileResponse
    {
        return $this->serve($request, $ppdbRegistration->photo_path, 'pas-foto');
    }

    public function payment(Request $request, PPDBRegistration $ppdbRegistration): BinaryFileResponse
    {
        $payment = $ppdbRegistration->payment;

        return $this->serve($request, $payment?->proof_path, 'bukti-pembayaran', $payment?->proof_original_name);
    }

    public function document(Request $request, PPDBRegistration $ppdbRegistration, string $type): BinaryFileResponse
    {
        $document = $ppdbRegistration->documents()->where('type', $type)->first();

        return $this->serve($request, $document?->file_path, 'dokumen-'.$type, $document?->original_name);
    }

    private function serve(Request $request, ?string $path, string $baseName, ?string $originalName = null): BinaryFileResponse
    {
        if (! is_string($path) || trim($path) === '') {
            abort(404);
        }

        $disk = null;
        foreach (['local', 'public'] as $candidate) {
            if (Storage::disk($candidate)->exists($path)) {
                $disk = $candidate;
                break;
            }
        }

        abort_if($disk === null, 404);

        $storage = Storage::disk($disk);
        $mime = $storage->mimeType($path) ?: 'application/octet-stream';
        $filename = $this->filename($baseName, $originalName, $path, $mime);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->file($storage->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function filename(string $baseName, ?string $originalName, string $path, string $mime): string
    {
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'txt', 'doc', 'docx', 'xls', 'xlsx'];
        $extension = null;

        foreach ([$originalName, $path] as $candidate) {
            if (! is_string($candidate) || $candidate === '') {
                continue;
            }

            $candidateExtension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
            if (in_array($candidateExtension, $allowed, true)) {
                $extension = $candidateExtension;
                break;
            }
        }

        $extension ??= match (true) {
            $mime === 'application/pdf' => 'pdf',
            $mime === 'image/png' => 'png',
            $mime === 'image/webp' => 'webp',
            in_array($mime, ['image/jpeg', 'image/jpg'], true) => 'jpg',
            default => 'bin',
        };

        $safe = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $baseName) ?: 'berkas';

        return $safe.'.'.$extension;
    }
}
