<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\DocumentImporter;
use App\Services\MarkdownExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentExportTest extends TestCase
{
    use RefreshDatabase;

    private const MARKDOWN = <<<'MD'
        # Plan

        Some **bold**, *italic* and <u>underlined</u> text with a [link](https://example.com).

        ## Steps

        1. first
        2. second

        - apple
        - pear

        > quoted
        MD;

    public function test_markdown_survives_an_import_and_export_round_trip(): void
    {
        // Raw HTML is stripped on import, so underline is checked separately below.
        $markdown = str_replace(['<u>', '</u>'], '', self::MARKDOWN);

        $document = (new DocumentImporter)->fromMarkdown($markdown);

        $this->assertSame($markdown."\n", (new MarkdownExporter)->export($document));
    }

    public function test_underline_and_edge_spaces_are_exported_cleanly(): void
    {
        $document = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'bold ', 'marks' => [['type' => 'bold']]],
            ['type' => 'text', 'text' => 'under', 'marks' => [['type' => 'underline']]],
            ['type' => 'text', 'text' => ' 2 * 3'],
        ]]]];

        $this->assertSame("**bold** <u>under</u> 2 \\* 3\n", (new MarkdownExporter)->export($document));
    }

    public function test_a_viewer_can_download_and_a_stranger_cannot(): void
    {
        $document = Document::factory()->create(['title' => 'Q3 Plan!']);
        $viewer = User::factory()->create();
        $document->shares()->create(['user_id' => $viewer->id, 'permission' => 'viewer']);

        $response = $this->actingAs($viewer)->get(route('documents.export', $document));
        $response->assertOk()->assertDownload('q3-plan.md');
        $this->assertNotSame('', $response->streamedContent());

        $this->actingAs(User::factory()->create())
            ->get(route('documents.export', $document))
            ->assertForbidden();
    }
}
