<?php

namespace App\Http\Requests;

use App\Services\DocumentImporter;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class ImportDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'extensions:'.implode(',', DocumentImporter::EXTENSIONS),
                'max:'.DocumentImporter::MAX_KILOBYTES,
                // The extension is only a claim. Text files have no reliable
                // signature, so check the bytes are actually readable text.
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }
                    $text = (string) file_get_contents($value->getRealPath());
                    if (trim($text) === '') {
                        $fail('The file is empty.');
                    } elseif (str_contains($text, "\0") || ! mb_check_encoding($text, 'UTF-8')) {
                        $fail('The file must be plain UTF-8 text.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Choose a file to import.',
            'file.extensions' => 'Only .txt and .md files can be imported.',
            'file.max' => 'The file is too large (limit: 1 MB).',
            'file.uploaded' => 'The file could not be uploaded. It may be too large (limit: 1 MB).',
        ];
    }
}
