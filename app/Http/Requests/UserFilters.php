<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UserFilters extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:120', 'role' => 'nullable|in:admin,user',
            'state' => 'nullable|in:regular,pending,holding,suspended,deleted', 'from' => 'nullable|date_format:Y-m-d',
            'until' => ['nullable', 'date_format:Y-m-d', ...($this->input('from') ? ['after_or_equal:from'] : [])],
        ];
    }
}
