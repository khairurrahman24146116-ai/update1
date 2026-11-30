<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPPDBDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['valid', 'ditolak'])],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:status,ditolak'],
        ];
    }
}
