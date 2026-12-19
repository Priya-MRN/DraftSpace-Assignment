<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\MarkdownExporter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentExportController extends Controller
{
    /**
     * Downloads the document as a Markdown file. Anyone who can view it can export it.
     */
    public function __invoke(Document $document, MarkdownExporter $exporter): StreamedResponse
    {
        Gate::authorize('view', $document);

        $filename = (Str::slug($document->title) ?: 'document').'.md';

        return response()->streamDownload(
            fn () => print ($exporter->export($document->content ?? [])),
            $filename,
            ['Content-Type' => 'text/markdown; charset=UTF-8'],
        );
    }
}
