<?php

namespace Database\Seeders;

use App\Enums\SharePermission;
use App\Models\User;
use App\Services\DocumentImporter;
use Illuminate\Database\Seeder;

/**
 * Two demo accounts for reviewing the sharing flow. Safe to run more than once.
 */
class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $alice = $this->demoUser('Alice Owner', 'alice@draftspace.test');
        $bob = $this->demoUser('Bob Reviewer', 'bob@draftspace.test');

        if ($alice->documents()->exists()) {
            return;
        }

        $importer = new DocumentImporter;

        $welcome = $alice->documents()->create([
            'title' => 'Welcome to DraftSpace',
            'content' => $importer->fromMarkdown(<<<'MD'
                # Welcome to DraftSpace

                This document belongs to **Alice** and is shared with **Bob** as an *editor*.

                ## Try it

                1. Edit this text. Changes save automatically.
                2. Use the toolbar for headings, lists and formatting.
                3. Sign in as Bob to see it under "Shared with me".

                ## What you can do

                - Create, rename and delete documents
                - Import `.txt` and `.md` files as new documents
                - Share with another user as viewer or editor
                MD),
        ]);
        $welcome->shares()->create(['user_id' => $bob->id, 'permission' => SharePermission::Editor]);

        $readOnly = $alice->documents()->create([
            'title' => 'Release checklist (read-only for Bob)',
            'content' => $importer->fromMarkdown(<<<'MD'
                ## Release checklist

                Bob can read this document but cannot change it.

                - Run the test suite
                - Check the demo accounts
                - Record the walkthrough
                MD),
        ]);
        $readOnly->shares()->create(['user_id' => $bob->id, 'permission' => SharePermission::Viewer]);

        $alice->documents()->create([
            'title' => 'Private notes',
            'content' => $importer->fromPlainText("Only Alice can open this document.\n\nIt is not shared with anyone."),
        ]);
    }

    private function demoUser(string $name, string $email): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => self::DEMO_PASSWORD, 'email_verified_at' => now()],
        );
    }
}
