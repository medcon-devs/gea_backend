<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'name'                       => 'required|string|max:255',
            'email'                      => 'required|email|unique:users,email',
            'password'                   => 'required|string|min:6',
            'profession'                 => 'nullable|string|max:100',
            'specialization'             => 'nullable|string|max:100',
            'phone'                      => 'nullable|string|max:30',
            'country'                    => 'nullable|string|max:100',
            'heard_about'                => 'nullable|string|max:255',
            'subscribed_newsletter'     => 'boolean',
            
        ];
    }
}
