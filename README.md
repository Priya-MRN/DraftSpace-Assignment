# DraftSpace

A lightweight document editor inspired by Google Docs: write rich-text documents, import text and Markdown files, and share documents with other users as a viewer or an editor.

- **Live demo:** https://draftspace-2wol.onrender.com (free hosting: the first visit after a quiet period can take up to a minute to wake up; the free database runs until 18 January 2027. If it is slow or down, see "If the live site does not respond" in [SUBMISSION.md](SUBMISSION.md))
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

You do not need to run anything to review the product: the live demo above is the same build. These steps are for running it on your own machine.

There are two ways. **Option A is the quickest** and needs only Docker.

| | Option A: Docker | Option B: PHP and Node |
|---|---|---|
| You need | Docker Desktop (or Docker Engine with Compose) | PHP 8.2 or newer with the `pdo_sqlite` extension, Composer 2, Node 20 or newer |
| Database | PostgreSQL, started for you | SQLite, a single file |
| Opens at | http://localhost:8080 | http://localhost:8000 |
| First run takes | A few minutes (it builds the image) | A few minutes (it downloads dependencies) |

### Step 1: get the code

Either unzip `DraftSpace-source.zip` and open the `DraftSpace` folder inside it, or clone the repository:

```bash
git clone https://github.com/Priya-MRN/DraftSpace-Assignment.git
cd DraftSpace-Assignment
```

Run every command below from inside that folder.

### Option A: Docker

1. Make sure Docker is running.
2. Start the app:

   ```bash
   docker compose up --build
   ```

3. Wait until the log shows `FrankenPHP started` and `server running`. On start, the container creates the database tables and the two demo accounts by itself.
4. Open http://localhost:8080 and sign in (see [Sign in](#sign-in) below).

To stop it, press `Ctrl+C`. To stop it and delete its database as well:

```bash
docker compose down -v
```

### Option B: PHP and Node

Run these in order. Each line must finish without an error before the next.

```bash
cp .env.example .env                  # 1. settings file (SQLite is already selected in it)
composer install                      # 2. PHP dependencies
php artisan key:generate              # 3. encryption key, written into .env
touch database/database.sqlite        # 4. empty database file
php artisan migrate --seed            # 5. tables, two demo accounts, sample documents
npm install                           # 6. frontend dependencies
npm run build                         # 7. compile the frontend
php artisan serve                     # 8. start the server
```

On Windows Command Prompt, use `copy .env.example .env` for line 1 and `type nul > database\database.sqlite` for line 4. In Git Bash or PowerShell the lines above work as written.

Open http://localhost:8000 and sign in. To stop the server, press `Ctrl+C`.

While developing, run `npm run dev` in a second terminal instead of `npm run build`, so frontend changes show up without rebuilding.

### Sign in

The login page has a button for each demo account. Click one, then **Log in**.

| Account | Email | Password |
|---|---|---|
| Alice (owner) | `alice@draftspace.test` | `password` |
| Bob (shared with) | `bob@draftspace.test` | `password` |

You should see the dashboard with three documents for Alice, or two under "Shared with me" for Bob. You can also register your own account.

### If something goes wrong

| Problem | Fix |
|---|---|
| `port is already allocated` or `address already in use` | Something else is using the port. Option A: change `"8080:8080"` to `"8081:8080"` in `compose.yaml` and open port 8081. Option B: run `php artisan serve --port=8001` |
| Blank page, or `Vite manifest not found` (Option B) | The frontend was not built. Run `npm run build` |
| `could not find driver` (Option B) | PHP is missing the SQLite extension. Enable `pdo_sqlite` in `php.ini`, or use Option A |
| `No application encryption key has been specified` (Option B) | Run `php artisan key:generate` |
| The demo accounts cannot sign in (Option B) | The database was not seeded. Run `php artisan migrate:fresh --seed` (this resets all data) |
| Want a clean start | Option A: `docker compose down -v`, then `docker compose up --build`. Option B: `php artisan migrate:fresh --seed` |

## Tests

```bash
php artisan test
```

Needs the Option B setup (at least `cp .env.example .env`, `composer install` and `php artisan key:generate`). 54 feature tests run against an in-memory SQLite database, so they do not touch your local data. The ones about this product are in `tests/Feature/Document*.php`:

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
