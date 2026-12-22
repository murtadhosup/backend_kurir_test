<?php

namespace App\Http\Requests;

use App\Enums\VehicleType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourierRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:30', Rule::unique('couriers', 'code')],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', Rule::unique('couriers', 'phone')],
            'email' => ['nullable', 'email:rfc', 'max:150', Rule::unique('couriers', 'email')],
            'level' => ['required', 'integer', 'between:1,5'],
            'vehicle_type' => ['nullable', Rule::enum(VehicleType::class)],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'registered_at' => ['nullable', 'date'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number format is invalid.',
            'level.between' => 'The courier level must be between 1 and 5.',
        ];
    }
}
