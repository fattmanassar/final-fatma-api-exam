<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreStudentRequest extends FormRequest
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
                'name' => 'required|max:255',
                'email' => 'required|unique:students',
                'password' => [
                    'required',
                    'string',
                    'confirmed',
                    Password::min(12)
                        ->letters()
                        ->mixedCase()
                        ->numbers()
                        ->symbols(),
                ],
                'grade' => 'required|numeric|between:60,100',
                'type' => 'required|in:Scientific,literary,religious,industrial'
            ];
    }


    public function messages(): array
    {
        return [
            'name.required' => 'الاسم مطلوب'
        ];
    }
}
