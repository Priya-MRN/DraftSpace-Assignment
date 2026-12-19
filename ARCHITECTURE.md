# Architecture note

## What I prioritised

One journey had to work completely and reliably: **sign in, create a document, write and format it, leave, come back and find it unchanged, share it, and open it as the other user with the right level of access.** Everything else was judged by whether it made that journey more trustworthy.

In order:

1. **Not losing or corrupting what the user wrote.** Autosave with a visible state, a retry path, and stored content that always opens.
2. **Access rules enforced on the server.** The UI hides what you cannot do, but every rule is a policy check and has a test.
3. **A file import that produces a real, editable document**, not an attachment.
4. **Something reviewers can run**: seeded accounts, one-click demo sign-in, one Docker image.

## Stack

| Layer | Choice | Why |
|---|---|---|
| Backend | Laravel 12, PHP 8.4 | My strongest stack. Policies, form requests and Eloquent cover this problem with little code |
| Frontend | Vue 3, TypeScript, Inertia, Tailwind, shadcn-vue components | Server-driven pages without building a separate API and client-side router |
| Editor | Tiptap 3 (ProseMirror) | A real schema-based editor. Building rich text from scratch would have used the whole timebox |
| Database | PostgreSQL in production, SQLite for local development and tests | Portable migrations; no database-specific queries |
| Hosting | One Docker image (FrankenPHP) on Render, with Render Postgres | Same image locally and deployed; free for reviewers and no card needed |

I started from the official Laravel Vue starter kit so login, registration, layout and UI components were not time spent.

## Data model

```
users ──< documents (user_id = owner; title; content JSON)
              └──< document_shares (document_id, user_id, permission: viewer | editor)
```

- A document has exactly one owner. Ownership is the `user_id` column, not a share row, so "owner" can never be revoked by accident.
- `document_shares` has a unique index on `(document_id, user_id)`: one role per person per document. Sharing again with the same person updates the role.
- Indexes follow the two dashboard queries: `documents(user_id, updated_at)` for "my documents", `document_shares(user_id)` for "shared with me".

## Key decisions

**Content is stored as Tiptap JSON, not HTML.** JSON is the editor's native format, so save and reopen is lossless. It also means the app never injects stored HTML into the page, which removes the main XSS route.

**The server does not trust the editor.** Anyone with edit access can post any JSON to the save endpoint. `TiptapContent::clean()` runs on every save and import: it keeps only known nodes and marks, limits link targets to `http`, `https` and `mailto`, and repairs structure (for example, text directly inside a list item is wrapped in a paragraph). A stored document can therefore always be opened and edited.

**Permissions live in one policy.** `DocumentPolicy` answers view / update / delete / share. Owner: all four. Editor: view and update. Viewer: view. Share routes use scoped bindings, so a share id only resolves under its own document. The page receives a `can` object for the UI, but the server check is the one that counts.

**Autosave is serial and debounced.** `useAutosave` sends one request at a time, so an older save can never overwrite a newer one. Edits made during a save are sent straight after it. Failures show "Not saved" with a reason and Retry; leaving the page with unsaved work prompts first.

**Import converts, it does not attach.** `.md` goes Markdown to HTML (raw HTML stripped) to editor JSON; `.txt` becomes paragraphs. The uploaded file is not kept. Validation checks extension, size and that the bytes really are UTF-8 text, and rejects files that would be too large to save once converted.

**Demo accounts are protected.** Their password is public, so they cannot change their profile or password or delete themselves.

## What I deliberately left out

| Left out | Why |
|---|---|
| Real-time co-editing, presence | Needs a sync layer (CRDT/OT and websockets). Not achievable well in the timebox |
| Conflict handling between two editors | Today the last save wins. See "next" below |
| Comments, suggestions, version history | Each is a feature of its own; none is needed for the core journey |
| `.docx` import, PDF export | Parsing and layout work with many edge cases. Markdown export was cheap, so I added that |
| Share by link, invitations to unregistered emails | Sharing requires an existing account, which keeps access rules simple |
| Email verification, password reset emails | No mail service configured; not needed to review the product |
| Pagination and search on the dashboard | Lists are unbounded; fine at demo scale |
| Frontend unit tests | Coverage is server-side feature tests plus a scripted browser run. `useAutosave` is the first thing I would unit test |

## Known limitations

- **Last write wins.** If two people edit the same document at once, the later save replaces the earlier one without warning.
- Each save sends the whole document (limit 1 MB). Fine for text documents, wasteful for very large ones.
- Markdown tables, images and task lists are flattened to text on import.
- The TypeScript type-check (`vue-tsc`) is not part of the build; the starter kit's own type configuration has errors I did not spend time on.

## What I would build next (2-4 more hours)

1. **Conflict detection**: send the document's last known `updated_at` with each save and return a 409 when it is stale, with a "reload / keep mine" choice. This is the biggest remaining risk to user data.
2. **Version history**: a snapshot table written on save (throttled), with restore. It also makes an editor's mistake recoverable by the owner.
3. **Unit tests for `useAutosave`** and one browser test in CI for the main journey.
4. **`.docx` import** through a converter library, reusing the same clean-and-repair step.
5. Dashboard search and pagination.
