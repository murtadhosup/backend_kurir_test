<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCourierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation by normalizing comma-separated level filters.
     */
    protected function prepareForValidation(): void
    {
        $level = $this->input('level');

        if (is_string($level)) {
            $trimmed = trim($level);

            if ($trimmed === '') {
                return;
            }

            $parts = array_values(array_filter(
                array_map('trim', explode(',', $trimmed)),
                static fn (string $part): bool => $part !== ''
            ));

            $this->merge(['level_list' => $parts]);
        } elseif (is_array($level)) {
            $parts = array_values(array_filter(
                array_map(static fn (mixed $item): mixed => is_string($item) ? trim($item) : $item, $level),
                static fn (mixed $part): bool => $part !== '' && $part !== null
            ));

            $this->merge(['level_list' => $parts]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'level_list' => ['nullable', 'array'],
            'level_list.*' => ['integer', 'between:1,5'],
            'sort_by' => ['nullable', 'string', Rule::in(['name', 'registered_at', 'created_at'])],
            'sort_dir' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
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
            'level_list.*.integer' => 'Each level filter value must be an integer between 1 and 5.',
            'level_list.*.between' => 'Each level filter value must be between 1 and 5.',
            'sort_by.in' => 'The sort_by field must be one of: name, registered_at, created_at.',
            'sort_dir.in' => 'The sort_dir field must be either asc or desc.',
        ];
    }

    /**
     * Get validated level values as integers.
     *
     * @return list<int>
     */
    public function levels(): array
    {
        $levels = $this->validated('level_list', []);

        return array_values(array_unique(array_map('intval', $levels)));
    }

    /**
     * Get the requested sort column (defaults to name).
     */
    public function sortBy(): string
    {
        return (string) ($this->validated('sort_by') ?? 'name');
    }

    /**
     * Get the requested sort direction, if provided.
     */
    public function sortDir(): ?string
    {
        return $this->validated('sort_dir');
    }

    /**
     * Get the pagination size (defaults to 15).
     */
    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 15);
    }
}
