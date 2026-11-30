<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ServesPrivateFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyPPDBPaymentRequest;
use App\Models\PPDBPayment;
use App\Models\PPDBRegistration;
use App\Models\PPDBSetting;
use App\Services\ActivityLogger;
use Illuminate\Validation\ValidationException;

class PPDBPaymentController extends Controller
{
    use ServesPrivateFiles;

    public function verify(VerifyPPDBPaymentRequest $request, PPDBRegistration $ppdbRegistration)
    {
        $data = $request->validated();

        $payment = $ppdbRegistration->payment()->firstOrCreate([], [
            'status' => 'belum_bayar',
            'amount' => PPDBSetting::current()->payment_amount,
        ]);

        if ($data['status'] === 'lunas') {
            $method = $data['method'] ?? $payment->method ?? 'transfer';

            if ($method === 'tunai' && (empty($data['amount']) || empty($data['paid_at']))) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal dan tanggal pelunasan tunai wajib diisi.',
                ]);
            }

            $payment->update([
                'method' => $method,
                'status' => 'lunas',
                'amount' => $data['amount'] ?? $payment->amount ?? PPDBSetting::current()->payment_amount,
                'paid_at' => $data['paid_at'] ?? $payment->paid_at ?? now()->toDateString(),
                'note' => $data['note'] ?? null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);
        } else {
            $payment->update([
                'status' => 'ditolak',
                'note' => $data['note'],
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);
        }

        ActivityLogger::log('ppdb_payment.verify', $request->user(), PPDBPayment::class, $payment->id, [
            'registration_number' => $ppdbRegistration->registration_number,
            'status' => $payment->status,
            'method' => $payment->method,
            'amount' => $payment->amount,
        ]);

        return $payment->fresh();
    }

    public function downloadProof(PPDBRegistration $ppdbRegistration)
    {
        $payment = $ppdbRegistration->payment;

        return $this->privateFileResponse($payment?->proof_path);
    }
}
