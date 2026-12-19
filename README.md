# DraftSpace

A lightweight document editor inspired by Google Docs: write rich-text documents, import text and Markdown files, and share documents with other users as a viewer or an editor.

- **Live demo:** https://draftspace-2wol.onrender.com (free hosting: the first visit after a quiet period can take up to a minute to wake up)
- **Demo accounts** (password for both: `password`)
  - `alice@draftspace.test` owns three sample documents
  - `bob@draftspace.test` has one of them shared as editor and one as viewer
- You can also register your own account.

## What it does

| Area | What works |
|---|---|
| Documents | Create, rename (in the editor or from the dashboard), edit, delete, reopen |
| Editor | Bold, italic, underline, headings 1-3, bulleted and numbered lists, quotes, undo/redo, keyboard shortcuts |
| Saving | Autosave about a second after you stop typing, with a Saving / Saved / Not saved indicator and Retry. `Ctrl+S` saves at once |
| File import | Upload a `.txt` or `.md` file (up to 1 MB) and it becomes a new editable document. Markdown headings, lists, bold, italic, links, quotes and code are kept |
| Sharing | The owner shares by email with a registered user as **viewer** (read only) or **editor** (can change title and content). The owner can change the role or remove access. Only the owner can delete or share |
| Dashboard | "My documents" and "Shared with me" are separate sections; shared cards show the owner and your permission |
| Export | Download any document you can open as Markdown |

### Supported import file types

Only `.txt` and `.md` (`.markdown`) files, UTF-8, up to 1 MB. This is also stated next to the Import button. Tables, images and task-list checkboxes have no equivalent in the editor: their text is kept as plain paragraphs or list items, and images are dropped. `.docx` is not supported.

## Run it locally

### Option A: Docker (nothing else to install)

```bash
docker compose up --build
```

Open http://localhost:8080. This runs the same image as the live demo, with PostgreSQL. The database is migrated and the demo accounts are seeded on start.

### Option B: PHP and Node on your machine

Needs PHP 8.2+ (with `pdo_sqlite`), Composer and Node 20+.

```bash
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite        # Windows: type nul > database\database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open http://localhost:8000. For live reload while developing, run `npm run dev` beside `php artisan serve` instead of `npm run build`.

## Tests

```bash
php artisan test
```

54 feature tests run against an in-memory SQLite database. The ones about this product are in `tests/Feature/Document*.php`:

- `DocumentTest`: create, save and reopen with formatting intact, rename, validation, and that unsafe or malformed content is cleaned before it is stored
- `DocumentSharingTest`: every role against every action (no access, viewer, editor, owner), share validation, and the owned/shared split on the dashboard
- `DocumentImportTest`: Markdown and text import, rejected file types and sizes, script stripping
- `DocumentExportTest`: Markdown import then export gives the same text back

## Where things are

| Path | Purpose |
|---|---|
| `routes/web.php` | All document routes |
| `app/Http/Controllers/Document*.php` | Documents, import, export, shares |
| `app/Policies/DocumentPolicy.php` | Who may view, edit, delete and share |
| `app/Services/TiptapContent.php` | Cleans and repairs editor JSON before it is stored |
| `app/Services/DocumentImporter.php`, `MarkdownExporter.php` | File to document, and document to Markdown |
| `resources/js/pages/documents/` | Dashboard (`Index.vue`) and editor (`Show.vue`) |
| `resources/js/composables/useAutosave.ts` | Autosave state machine |
| `Dockerfile`, `docker/`, `compose.yaml` | Deployment image and local Docker run |

More detail: [ARCHITECTURE.md](ARCHITECTURE.md), [AI-WORKFLOW.md](AI-WORKFLOW.md), [SUBMISSION.md](SUBMISSION.md).
