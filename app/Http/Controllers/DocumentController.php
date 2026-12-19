<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Services\TiptapContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    /**
     * The dashboard: documents the user owns, and documents shared with them.
     * Document bodies are never loaded here.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $owned = $user->documents()
            ->select(['id', 'title', 'updated_at'])
            ->withCount('shares')
            ->latest('updated_at')
            ->get()
            ->map(fn (Document $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'updated_at' => $document->updated_at->toIso8601String(),
                'shares_count' => $document->shares_count,
            ]);

        $shared = Document::query()
            ->join('document_shares', 'document_shares.document_id', '=', 'documents.id')
            ->where('document_shares.user_id', $user->id)
            ->orderByDesc('documents.updated_at')
            ->with('owner:id,name,email')
            ->get(['documents.id', 'documents.user_id', 'documents.title', 'documents.updated_at', 'document_shares.permission'])
            ->map(fn (Document $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'updated_at' => $document->updated_at->toIso8601String(),
                'owner' => $document->owner->only(['name', 'email']),
                'permission' => $document->permission,
            ]);

        return Inertia::render('documents/Index', [
            'owned' => $owned,
            'shared' => $shared,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $document = $request->user()->documents()->create([
            'title' => Document::DEFAULT_TITLE,
            'content' => TiptapContent::emptyDocument(),
        ]);

        return to_route('documents.show', $document);
    }

    public function show(Request $request, Document $document): Response
    {
        Gate::authorize('view', $document);

        $user = $request->user();
        $isOwner = $document->isOwnedBy($user);

        return Inertia::render('documents/Show', [
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'content' => $document->content ?? TiptapContent::emptyDocument(),
                'updated_at' => $document->updated_at->toIso8601String(),
            ],
            'owner' => ($isOwner ? $user : $document->owner)->only(['name', 'email']),
            'access' => $isOwner ? 'owner' : $document->permissionFor($user)->value,
            'can' => [
                'update' => $user->can('update', $document),
                'share' => $isOwner,
                'delete' => $isOwner,
            ],
            // Only the owner sees who else has access.
            'shares' => $isOwner
                ? $document->shares()->with('user:id,name,email')->oldest()->get()
                    ->map(fn (DocumentShare $share) => [
                        'id' => $share->id,
                        'user' => $share->user->only(['name', 'email']),
                        'permission' => $share->permission->value,
                    ])
                : [],
        ]);
    }

    /**
     * Saves a title, a body, or both. The editor autosaves with JSON requests;
     * the dashboard's rename form is a normal Inertia visit.
     */
    public function update(UpdateDocumentRequest $request, Document $document): JsonResponse|RedirectResponse
    {
        $changes = $request->safe()->only(['title', 'content']);

        if (isset($changes['content'])) {
            $changes['content'] = TiptapContent::clean($changes['content']);
        }

        $document->update($changes);

        if ($request->expectsJson()) {
            return response()->json([
                'title' => $document->title,
                'updated_at' => $document->updated_at->toIso8601String(),
            ]);
        }

        return back();
    }

    public function destroy(Document $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $document->delete();

        return to_route('dashboard');
    }
}
