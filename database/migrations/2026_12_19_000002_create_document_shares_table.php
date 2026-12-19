<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 16); // App\Enums\SharePermission
            $table->timestamps();

            // One share per person per document; also serves lookups by document.
            $table->unique(['document_id', 'user_id']);
            // "Shared with me" looks shares up by recipient.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_shares');
    }
};
