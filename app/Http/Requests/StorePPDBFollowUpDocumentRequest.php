<?php

namespace App\Http\Requests;

use App\Models\PPDBDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePPDBFollowUpDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'registration_number' => ['required', 'string', 'max:50'],
            'nik' => ['required', 'string', 'size:16', 'regex:/^[0-9]+$/'],
            'type' => ['required', Rule::in([...array_keys(PPDBDocument::TYPES), 'bukti_bayar'])],
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ];
    }
}
