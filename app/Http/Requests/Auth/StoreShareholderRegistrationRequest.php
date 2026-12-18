<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreShareholderRegistrationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s().-]/', '', (string) $this->input('phone_number'));

        if (preg_match('/^0\d{10}$/', $phone)) {
            $phone = '+234'.substr($phone, 1);
        }

        $this->merge([
            'phone_number' => $phone,
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone_number' => [
                'required',
                'string',
                'regex:/^\+?[1-9]\d{7,14}$/',
                Rule::unique('shareholder_profiles', 'phone_number'),
            ],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'residential_address' => ['required', 'string', 'max:2000'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
            'transaction_pin' => ['required', 'digits:6', 'confirmed'],
        ];
    }
}
