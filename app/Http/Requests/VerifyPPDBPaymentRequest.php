<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPPDBPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['lunas', 'ditolak'])],
            'method' => ['nullable', Rule::in(['transfer', 'tunai'])],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:status,ditolak'],
        ];
    }
}
