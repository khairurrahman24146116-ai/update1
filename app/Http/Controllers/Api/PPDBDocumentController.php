<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ServesPrivateFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePPDBFollowUpDocumentRequest;
use App\Http\Requests\VerifyPPDBDocumentRequest;
use App\Models\PPDBDocument;
use App\Models\PPDBRegistration;
use App\Models\PPDBSetting;
use App\Services\ActivityLogger;
use Illuminate\Validation\ValidationException;

class PPDBDocumentController extends Controller
{
    use ServesPrivateFiles;

    public function publicStore(StorePPDBFollowUpDocumentRequest $request)
    {
        $data = $request->validated();

        $registration = PPDBRegistration::query()
            ->where('registration_number', trim($data['registration_number']))
            ->where('nik', $data['nik'])
            ->first();

        if (! $registration) {
            throw ValidationException::withMessages([
                'registration_number' => 'Data tidak ditemukan.',
            ]);
        }

        $file = $request->file('file');
        $type = $data['type'];

        if ($type === 'bukti_bayar') {
            $payment = $registration->payment()->firstOrCreate([], [
                'status' => 'belum_bayar',
                'amount' => PPDBSetting::current()->payment_amount,
            ]);

            if ($payment->status === 'lunas') {
                throw ValidationException::withMessages([
                    'file' => 'Pembayaran sudah lunas, bukti tidak dapat diunggah ulang.',
                ]);
            }

            $path = $file->store('ppdb/payments', 'local');
            $this->deletePrivateFile($payment->proof_path);

            $payment->update([
                'method' => 'transfer',
                'status' => 'menunggu_verifikasi',
                'proof_path' => $path,
                'proof_original_name' => $file->getClientOriginalName(),
                'proof_mime_type' => $file->getMimeType(),
                'proof_size' => $file->getSize(),
                'proof_uploaded_at' => now(),
                'note' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            ActivityLogger::logGuest('ppdb_payment.proof_upload', [
                'registration_number' => $registration->registration_number,
                'payment_id' => $payment->id,
            ]);

            return response()->json([
                'message' => 'Bukti pembayaran berhasil diunggah.',
                'type' => $type,
                'status' => 'menunggu_verifikasi',
            ]);
        }

        $document = $registration->documents()->firstOrNew(['type' => $type]);

        if ($document->status === 'valid') {
            throw ValidationException::withMessages([
                'file' => 'Berkas sudah valid, hubungi panitia jika perlu mengganti.',
            ]);
        }

        $path = $file->store('ppdb/documents/'.$registration->id, 'local');
        $this->deletePrivateFile($document->file_path);

        $document->fill([
            'status' => 'diunggah',
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'note' => null,
            'uploaded_at' => now(),
            'verified_by' => null,
            'verified_at' => null,
        ]);
        $document->save();

        ActivityLogger::logGuest('ppdb_document.upload', [
            'registration_number' => $registration->registration_number,
            'type' => $type,
        ]);

        return response()->json([
            'message' => 'Berkas berhasil diunggah.',
            'type' => $type,
            'status' => 'diunggah',
        ]);
    }

    public function verify(VerifyPPDBDocumentRequest $request, PPDBRegistration $ppdbRegistration, string $type)
    {
        $document = $ppdbRegistration->documents()->where('type', $type)->first();

        if (! $document || ! $document->file_path) {
            throw ValidationException::withMessages([
                'document' => 'Berkas belum diunggah.',
            ]);
        }

        $data = $request->validated();

        $document->update([
            'status' => $data['status'],
            'note' => $data['note'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        ActivityLogger::log('ppdb_document.verify', $request->user(), PPDBDocument::class, $document->id, [
            'registration_number' => $ppdbRegistration->registration_number,
            'type' => $type,
            'status' => $data['status'],
        ]);

        return $document->fresh();
    }

    public function download(PPDBRegistration $ppdbRegistration, string $type)
    {
        $document = $ppdbRegistration->documents()->where('type', $type)->firstOrFail();

        return $this->privateFileResponse($document->file_path);
    }
}
