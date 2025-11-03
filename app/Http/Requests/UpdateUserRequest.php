<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
{
    return [
        'id'                => 'nullable|integer|exists:users,id',
        'name'              => 'sometimes|string|max:255',
        'email'             => 'sometimes|email',
        'profession'        => 'sometimes|string|max:255',
        'specialization'    => 'sometimes|string|max:255',
        'country'           => 'sometimes|string|max:255',
        'phone'             => 'sometimes|string|max:20',
        'subscribed_newsletter' => 'sometimes|boolean',
    ];
}

}
