<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePPDBSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'offline_enabled' => ['required', 'boolean'],
            'payment_deadline_days' => ['required', 'integer', 'min:1', 'max:365'],
            'payment_amount' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ];
    }
}
