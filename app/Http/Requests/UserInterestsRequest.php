<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserInterestsRequest extends FormRequest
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
            'live_webinars'             => 'boolean',
            'cme_credits'               => 'boolean',
            'research_collaborations'   => 'boolean',
            'clinical_case_discussions' => 'boolean',
            'study_resources'           => 'boolean',
        ];
    }
}
