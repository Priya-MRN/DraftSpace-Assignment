<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private function body(string $text): array
    {
        return ['type' => 'doc', 'content' => [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Title']]],
            ['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => $text, 'marks' => [['type' => 'bold'], ['type' => 'underline']]],
            ]],
            ['type' => 'bulletList', 'content' => [
                ['type' => 'listItem', 'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'item']]],
                ]],
            ]],
        ]];
    }

    public function test_guests_cannot_reach_documents(): void
    {
        $document = Document::factory()->create();

        $this->get(route('documents.show', $document))->assertRedirect('/login');
        $this->post(route('documents.store'))->assertRedirect('/login');
    }

    public function test_a_user_can_create_a_document_and_is_taken_to_it(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('documents.store'));

        $document = $user->documents()->sole();
        $response->assertRedirect(route('documents.show', $document));
        $this->assertSame(Document::DEFAULT_TITLE, $document->title);
    }

    public function test_saved_formatting_survives_a_reopen(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();
        $body = $this->body('Hello world');

        $this->actingAs($user)
            ->patchJson(route('documents.update', $document), ['content' => $body])
            ->assertOk()
            ->assertJsonStructure(['title', 'updated_at']);

        $this->actingAs($user)
            ->get(route('documents.show', $document))
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/Show')
                ->where('document.content', $body)
                ->where('access', 'owner')
                ->where('can.update', true)
            );
    }

    public function test_spaces_at_the_edges_of_formatted_text_are_kept(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();
        $body = ['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => 'bold ', 'marks' => [['type' => 'bold']]],
                ['type' => 'text', 'text' => ' plain '],
                ['type' => 'text', 'text' => ' ', 'marks' => [['type' => 'italic']]],
            ]],
        ]];

        $this->actingAs($user)
            ->patchJson(route('documents.update', $document), ['content' => $body])
            ->assertOk();

        $this->assertSame($body, $document->refresh()->content);
    }

    public function test_a_document_can_be_renamed_without_touching_its_content(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();
        $original = $document->content;

        $this->actingAs($user)
            ->patch(route('documents.update', $document), ['title' => '  Q3 plan  '])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame('Q3 plan', $document->title);
        $this->assertSame($original, $document->content);
    }

    public function test_invalid_updates_are_rejected(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();

        $this->actingAs($user)
            ->patchJson(route('documents.update', $document), ['title' => '   '])
            ->assertJsonValidationErrors('title');

        $this->actingAs($user)
            ->patchJson(route('documents.update', $document), ['title' => str_repeat('a', 256)])
            ->assertJsonValidationErrors('title');

        $this->actingAs($user)
            ->patchJson(route('documents.update', $document), ['content' => ['type' => 'not-a-doc']])
            ->assertJsonValidationErrors('content');
    }

    public function test_unsafe_content_is_stripped_before_it_is_stored(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->patchJson(route('documents.update', $document), ['content' => [
            'type' => 'doc',
            'content' => [
                ['type' => 'iframe', 'attrs' => ['src' => 'https://evil.test']],
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => 'click', 'marks' => [
                        ['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']],
                        ['type' => 'italic'],
                    ]],
                ]],
            ],
        ]])->assertOk();

        $this->assertSame([
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => 'click', 'marks' => [['type' => 'italic']]],
                ]],
            ],
        ], $document->refresh()->content);
    }

    public function test_misplaced_nodes_are_repaired_so_the_document_stays_editable(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();
        $text = fn (string $value) => ['type' => 'text', 'text' => $value];

        $this->actingAs($user)->patchJson(route('documents.update', $document), ['content' => [
            'type' => 'doc',
            'content' => [
                $text('loose text'),
                ['type' => 'heading', 'attrs' => ['level' => 9], 'content' => [$text('Big'), ['type' => 'doc']]],
                ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$text('item')]]]],
                ['type' => 'paragraph', 'content' => [['type' => 'paragraph', 'content' => [$text('nested')]]]],
            ],
        ]])->assertOk();

        $paragraph = fn (string $value) => ['type' => 'paragraph', 'content' => [$text($value)]];

        $this->assertSame([
            'type' => 'doc',
            'content' => [
                $paragraph('loose text'),
                ['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [$text('Big')]],
                ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$paragraph('item')]]]],
                ['type' => 'paragraph'],
            ],
        ], $document->refresh()->content);
    }

    public function test_content_over_the_size_limit_is_rejected(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->patchJson(route('documents.update', $document), ['content' => [
            'type' => 'doc',
            'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => str_repeat('a', 1_000_001)]]]],
        ]])->assertJsonValidationErrors('content');
    }

    public function test_the_owner_can_delete_a_document(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user, 'owner')->create();

        $this->actingAs($user)
            ->delete(route('documents.destroy', $document))
            ->assertRedirect(route('dashboard'));

        $this->assertModelMissing($document);
    }
}
