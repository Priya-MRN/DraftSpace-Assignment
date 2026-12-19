<?php

namespace App\Models;

use App\Enums\SharePermission;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    public const DEFAULT_TITLE = 'Untitled document';

    protected $fillable = ['title', 'content'];

    /** @var array<int, SharePermission|null> Per-request memo for permissionFor(). */
    private array $permissionCache = [];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * The permission a non-owner has on this document, or null if none.
     */
    public function permissionFor(User $user): ?SharePermission
    {
        // One page load asks this several times (policy, props); look it up once.
        if (! array_key_exists($user->id, $this->permissionCache)) {
            $this->permissionCache[$user->id] = $this->shares()->where('user_id', $user->id)->first()?->permission;
        }

        return $this->permissionCache[$user->id];
    }
}
