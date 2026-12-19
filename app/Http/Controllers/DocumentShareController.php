<?php

namespace App\Http\Controllers;

use App\Enums\SharePermission;
use App\Http\Requests\ShareDocumentRequest;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DocumentShareController extends Controller
{
    /**
     * Grants a registered user access. Sharing again with the same person
     * changes their permission instead of creating a second share.
     */
    public function store(ShareDocumentRequest $request, Document $document): RedirectResponse
    {
        $recipient = User::where('email', $request->validated('email'))->firstOrFail();

        $document->shares()->updateOrCreate(
            ['user_id' => $recipient->id],
            ['permission' => $request->validated('permission')],
        );

        return back();
    }

    public function update(Request $request, Document $document, DocumentShare $share): RedirectResponse
    {
        Gate::authorize('share', $document);

        $share->update($request->validate([
            'permission' => ['required', Rule::enum(SharePermission::class)],
        ]));

        return back();
    }

    public function destroy(Document $document, DocumentShare $share): RedirectResponse
    {
        Gate::authorize('share', $document);

        $share->delete();

        return back();
    }
}
