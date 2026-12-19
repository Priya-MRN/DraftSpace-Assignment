<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Services\DocumentImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DocumentImportController extends Controller
{
    /**
     * Creates a new document from an uploaded .txt or .md file. The file is
     * read once and not stored; the document is the only thing kept.
     */
    public function __invoke(ImportDocumentRequest $request, DocumentImporter $importer): RedirectResponse
    {
        $file = $request->file('file');

        $title = Str::limit(
            trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'Imported document',
            250,
            ''
        );

        $content = $importer->import($file->get(), $file->getClientOriginalExtension());

        // The editor's JSON is larger than the source text. A document that
        // imports but is over the save limit could never be edited afterwards.
        if (strlen(json_encode($content)) > UpdateDocumentRequest::MAX_CONTENT_BYTES * 0.8) {
            throw ValidationException::withMessages([
                'file' => 'The file is too large to edit once imported. Split it into smaller files.',
            ]);
        }

        $document = $request->user()->documents()->create([
            'title' => $title,
            'content' => $content,
        ]);

        return to_route('documents.show', $document);
    }
}
