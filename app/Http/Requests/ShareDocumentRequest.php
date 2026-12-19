<?php

namespace App\Http\Requests;

use App\Enums\SharePermission;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShareDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('share', $this->route('document'));
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'exists:users,email',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value === $this->user()->email) {
                        $fail('You already own this document.');
                    }
                },
            ],
            'permission' => ['required', Rule::enum(SharePermission::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'email.exists' => 'No DraftSpace account uses that email address.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }
}
