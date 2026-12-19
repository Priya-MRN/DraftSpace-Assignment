<?php

namespace Tests\Feature;

use App\Enums\SharePermission;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentSharingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->document = Document::factory()->for($this->owner, 'owner')->create();
    }

    private function shareWithOther(SharePermission $permission)
    {
        return $this->document->shares()->create(['user_id' => $this->other->id, 'permission' => $permission]);
    }

    private function newBody(): array
    {
        return ['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'changed']]],
        ]];
    }

    public function test_a_user_without_access_is_refused_everything(): void
    {
        $this->actingAs($this->other);

        $this->get(route('documents.show', $this->document))->assertForbidden();
        $this->patchJson(route('documents.update', $this->document), ['title' => 'Hacked'])->assertForbidden();
        $this->delete(route('documents.destroy', $this->document))->assertForbidden();
        $this->post(route('documents.shares.store', $this->document), [
            'email' => $this->other->email, 'permission' => 'editor',
        ])->assertForbidden();

        $this->assertNotSame('Hacked', $this->document->refresh()->title);
    }

    public function test_the_owner_can_share_with_a_registered_user(): void
    {
        $this->actingAs($this->owner)
            ->post(route('documents.shares.store', $this->document), [
                'email' => strtoupper($this->other->email),
                'permission' => 'viewer',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('document_shares', [
            'document_id' => $this->document->id,
            'user_id' => $this->other->id,
            'permission' => 'viewer',
        ]);
    }

    public function test_sharing_twice_updates_the_permission_instead_of_duplicating(): void
    {
        $this->shareWithOther(SharePermission::Viewer);

        $this->actingAs($this->owner)->post(route('documents.shares.store', $this->document), [
            'email' => $this->other->email, 'permission' => 'editor',
        ]);

        $this->assertSame(1, $this->document->shares()->count());
        $this->assertSame(SharePermission::Editor, $this->document->permissionFor($this->other));
    }

    public function test_sharing_rejects_unknown_users_self_and_bad_permissions(): void
    {
        $this->actingAs($this->owner);
        $url = route('documents.shares.store', $this->document);

        $this->post($url, ['email' => 'nobody@example.com', 'permission' => 'viewer'])
            ->assertSessionHasErrors('email');
        $this->post($url, ['email' => $this->owner->email, 'permission' => 'viewer'])
            ->assertSessionHasErrors('email');
        $this->post($url, ['email' => $this->other->email, 'permission' => 'admin'])
            ->assertSessionHasErrors('permission');

        $this->assertSame(0, $this->document->shares()->count());
    }

    public function test_a_viewer_can_read_but_not_change_the_document(): void
    {
        $this->shareWithOther(SharePermission::Viewer);
        $this->actingAs($this->other);

        $this->get(route('documents.show', $this->document))
            ->assertInertia(fn (Assert $page) => $page
                ->where('access', 'viewer')
                ->where('can.update', false)
                ->where('can.share', false)
                ->where('shares', [])
            );

        $this->patchJson(route('documents.update', $this->document), ['content' => $this->newBody()])
            ->assertForbidden();
        $this->delete(route('documents.destroy', $this->document))->assertForbidden();
    }

    public function test_an_editor_can_change_content_but_not_delete_or_share(): void
    {
        $this->shareWithOther(SharePermission::Editor);
        $third = User::factory()->create();
        $this->actingAs($this->other);

        $this->patchJson(route('documents.update', $this->document), ['content' => $this->newBody()])
            ->assertOk();
        $this->assertSame($this->newBody(), $this->document->refresh()->content);

        $this->delete(route('documents.destroy', $this->document))->assertForbidden();
        $this->post(route('documents.shares.store', $this->document), [
            'email' => $third->email, 'permission' => 'editor',
        ])->assertForbidden();
    }

    public function test_the_owner_can_change_and_revoke_access(): void
    {
        $share = $this->shareWithOther(SharePermission::Editor);
        $this->actingAs($this->owner);

        $this->patch(route('documents.shares.update', [$this->document, $share]), ['permission' => 'viewer'])
            ->assertSessionHasNoErrors();
        $this->assertSame(SharePermission::Viewer, $share->refresh()->permission);

        $this->delete(route('documents.shares.destroy', [$this->document, $share]));
        $this->assertModelMissing($share);

        $this->actingAs($this->other)
            ->get(route('documents.show', $this->document))
            ->assertForbidden();
    }

    public function test_only_the_owner_can_change_or_revoke_shares(): void
    {
        $share = $this->shareWithOther(SharePermission::Editor);
        $viewer = User::factory()->create();
        $viewersShare = $this->document->shares()->create(['user_id' => $viewer->id, 'permission' => SharePermission::Viewer]);

        // An editor cannot promote someone else or remove them.
        $this->actingAs($this->other)
            ->patch(route('documents.shares.update', [$this->document, $viewersShare]), ['permission' => 'editor'])
            ->assertForbidden();
        $this->actingAs($this->other)
            ->delete(route('documents.shares.destroy', [$this->document, $viewersShare]))
            ->assertForbidden();

        // A viewer cannot promote themselves or rename the document.
        $this->actingAs($viewer)
            ->patch(route('documents.shares.update', [$this->document, $viewersShare]), ['permission' => 'editor'])
            ->assertForbidden();
        $this->actingAs($viewer)
            ->patchJson(route('documents.update', $this->document), ['title' => 'Renamed by viewer'])
            ->assertForbidden();

        $this->assertSame(SharePermission::Viewer, $viewersShare->refresh()->permission);
        $this->assertSame(SharePermission::Editor, $share->refresh()->permission);
        $this->assertNotSame('Renamed by viewer', $this->document->refresh()->title);
    }

    public function test_demo_accounts_cannot_change_their_profile_or_password(): void
    {
        $demo = User::factory()->create(['email' => 'alice@draftspace.test']);

        $this->actingAs($demo)->get(route('profile.edit'))->assertOk();
        $this->actingAs($demo)->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->actingAs($demo)->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();

        $this->assertSame('alice@draftspace.test', $demo->refresh()->email);
    }

    public function test_a_share_cannot_be_managed_through_another_document(): void
    {
        $share = $this->shareWithOther(SharePermission::Viewer);
        $attacker = User::factory()->create();
        $attackersDocument = Document::factory()->for($attacker, 'owner')->create();

        $this->actingAs($attacker)
            ->delete(route('documents.shares.destroy', [$attackersDocument, $share]))
            ->assertNotFound();

        $this->assertModelExists($share);
    }

    public function test_the_dashboard_separates_owned_and_shared_documents(): void
    {
        $this->shareWithOther(SharePermission::Viewer);
        $mine = Document::factory()->for($this->other, 'owner')->create(['title' => 'Mine']);
        Document::factory()->create(['title' => 'Somebody else']);

        $this->actingAs($this->other)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/Index')
                ->has('owned', 1)
                ->where('owned.0.id', $mine->id)
                ->has('shared', 1)
                ->where('shared.0.id', $this->document->id)
                ->where('shared.0.permission', 'viewer')
                ->where('shared.0.owner.name', $this->owner->name)
                ->missing('owned.0.content')
            );
    }
}
