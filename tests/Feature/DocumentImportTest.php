<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DocumentImportTest extends TestCase
{
    use RefreshDatabase;

    private function import(User $user, UploadedFile $file)
    {
        return $this->actingAs($user)->post(route('documents.import'), ['file' => $file]);
    }

    public function test_a_markdown_file_becomes_a_formatted_document(): void
    {
        $user = User::factory()->create();
        $markdown = "# Meeting notes\n\nSome **bold** and *italic* text.\n\n- one\n- two\n\n1. first\n2. second\n";

        $response = $this->import($user, UploadedFile::fake()->createWithContent('Meeting notes.md', $markdown));

        $document = $user->documents()->sole();
        $response->assertRedirect(route('documents.show', $document));
        $this->assertSame('Meeting notes', $document->title);

        $nodes = $document->content['content'];
        $this->assertSame(['heading', 'paragraph', 'bulletList', 'orderedList'], array_column($nodes, 'type'));
        $this->assertSame(1, $nodes[0]['attrs']['level']);
        $this->assertSame('Meeting notes', $nodes[0]['content'][0]['text']);
        $this->assertContains(
            ['type' => 'text', 'text' => 'bold', 'marks' => [['type' => 'bold']]],
            $nodes[1]['content'],
        );
        $this->assertCount(2, $nodes[2]['content']);
        // The editor can only edit list items that hold paragraphs.
        $this->assertSame(
            ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'one']]]]],
            $nodes[2]['content'][0],
        );
    }

    public function test_markdown_the_editor_has_no_node_for_is_kept_as_valid_text(): void
    {
        $user = User::factory()->create();
        $markdown = "| a | b |\n|---|---|\n| 1 | 2 |\n\n- [ ] task\n\n![alt](https://example.com/x.png)\n";

        $this->import($user, UploadedFile::fake()->createWithContent('table.md', $markdown));

        // No inline node may sit directly under the document or a list item.
        foreach ($user->documents()->sole()->content['content'] as $node) {
            $this->assertContains($node['type'], ['paragraph', 'bulletList']);
            foreach ($node['type'] === 'bulletList' ? $node['content'] : [] as $item) {
                $this->assertSame('paragraph', $item['content'][0]['type']);
            }
        }
    }

    public function test_an_import_that_would_be_too_large_to_save_is_rejected(): void
    {
        $user = User::factory()->create();
        // Under the 1 MB upload limit, but far over it once every short line is a node.
        $text = str_repeat("ab\n\n", 200_000);

        $this->import($user, UploadedFile::fake()->createWithContent('long.txt', $text))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $user->documents()->count());
    }

    public function test_a_text_file_becomes_paragraphs(): void
    {
        $user = User::factory()->create();

        $this->import($user, UploadedFile::fake()->createWithContent('notes.txt', "First line\r\nsecond line\r\n\r\nNew paragraph"));

        $this->assertSame([
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => 'First line'],
                    ['type' => 'hardBreak'],
                    ['type' => 'text', 'text' => 'second line'],
                ]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'New paragraph']]],
            ],
        ], $user->documents()->sole()->content);
    }

    public function test_raw_html_and_script_in_markdown_are_not_imported(): void
    {
        $user = User::factory()->create();
        $markdown = "Hello <script>alert(1)</script>\n\n[bad](javascript:alert(1)) and [good](https://example.com)";

        $this->import($user, UploadedFile::fake()->createWithContent('x.md', $markdown));

        $json = json_encode($user->documents()->sole()->content);
        $this->assertStringNotContainsString('javascript:', $json);
        $this->assertStringNotContainsString('"type":"script"', $json);
        $this->assertStringContainsString('https:\/\/example.com', $json);
    }

    public function test_unsupported_empty_oversized_and_binary_files_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->import($user, UploadedFile::fake()->create('report.docx', 10))->assertSessionHasErrors('file');
        $this->import($user, UploadedFile::fake()->createWithContent('empty.txt', "  \n"))->assertSessionHasErrors('file');
        $this->import($user, UploadedFile::fake()->create('big.md', 1025))->assertSessionHasErrors('file');
        $this->import($user, UploadedFile::fake()->createWithContent('fake.txt', "\x00\xFF\xFEbinary"))->assertSessionHasErrors('file');
        $this->actingAs($user)->post(route('documents.import'), [])->assertSessionHasErrors('file');

        $this->assertSame(0, $user->documents()->count());
    }
}
