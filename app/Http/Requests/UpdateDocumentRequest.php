<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    /** Largest document body accepted, measured as encoded JSON. */
    public const MAX_CONTENT_BYTES = 1_000_000;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('document'));
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => [
                'sometimes',
                'required',
                'array',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (($value['type'] ?? null) !== 'doc') {
                        $fail('The document content is not in a format the editor understands.');
                    } elseif (strlen(json_encode($value)) > self::MAX_CONTENT_BYTES) {
                        $fail('The document is too large to save (limit: 1 MB).');
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('title'))) {
            // NUL bytes cannot be stored in PostgreSQL.
            $this->merge(['title' => trim(str_replace("\0", '', $this->input('title')))]);
        }
    }
}
