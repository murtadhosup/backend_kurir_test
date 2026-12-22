<?php

namespace App\Http\Requests;

use App\Enums\VehicleType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierRequest extends FormRequest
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
        $courier = $this->route('courier');
        $requiredOrSometimes = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'code' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('couriers', 'code')->ignore($courier)],
            'name' => [$requiredOrSometimes, 'string', 'min:2', 'max:150'],
            'phone' => [$requiredOrSometimes, 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', Rule::unique('couriers', 'phone')->ignore($courier)],
            'email' => ['sometimes', 'nullable', 'email:rfc', 'max:150', Rule::unique('couriers', 'email')->ignore($courier)],
            'level' => [$requiredOrSometimes, 'integer', 'between:1,5'],
            'vehicle_type' => ['sometimes', 'nullable', Rule::enum(VehicleType::class)],
            'vehicle_plate' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'registered_at' => ['sometimes', 'nullable', 'date'],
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
