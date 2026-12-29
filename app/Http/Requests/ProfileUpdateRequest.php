<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Security\NotTemporaryEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new NotTemporaryEmail, Rule::unique(User::class)->ignore($this->user()->id)],
            // The email controls the account, so changing it needs the password.
            'current_password' => $this->input('email') === $this->user()->email ? ['nullable'] : ['required', 'current_password'],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
