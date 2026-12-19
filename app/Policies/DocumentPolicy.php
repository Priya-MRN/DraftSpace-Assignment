<?php

namespace App\Policies;

use App\Enums\SharePermission;
use App\Models\Document;
use App\Models\User;

/**
 * Owner: everything. Editor: view and edit content/title. Viewer: view only.
 * Deleting and managing shares stay with the owner.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $document->isOwnedBy($user) || $document->permissionFor($user) !== null;
    }

    public function update(User $user, Document $document): bool
    {
        return $document->isOwnedBy($user) || $document->permissionFor($user) === SharePermission::Editor;
    }

    public function delete(User $user, Document $document): bool
    {
        return $document->isOwnedBy($user);
    }

    public function share(User $user, Document $document): bool
    {
        return $document->isOwnedBy($user);
    }
}
