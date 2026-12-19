# Submission contents

| Item | Where |
|---|---|
| Source code | This repository: https://github.com/Priya-MRN/DraftSpace-Assignment |
| Setup and run instructions | [README.md](README.md) |
| Architecture note | [ARCHITECTURE.md](ARCHITECTURE.md) |
| AI workflow note | [AI-WORKFLOW.md](AI-WORKFLOW.md) |
| Live product URL | https://draftspace-2wol.onrender.com (free hosting: the first visit after a quiet period can take up to a minute to wake up) |
| Walkthrough video URL | `video-url.txt` in the Drive folder |
| Screenshots | `screenshots/` in the Drive folder |
| Live URL and test accounts | `LIVE-URL-AND-ACCOUNTS.txt` in the Drive folder |
| Source code zip | `source-code/DraftSpace-source.zip` in the Drive folder |

## Accounts for review

| User | Email | Password | What they see |
|---|---|---|---|
| Alice (owner) | `alice@draftspace.test` | `password` | Three documents: one shared with Bob as editor, one shared as viewer, one private |
| Bob | `bob@draftspace.test` | `password` | Two documents under "Shared with me": one he can edit, one read-only |

The login page has a button for each. You can also register a new account and share a document with it by email.

## Suggested five-minute review

1. Sign in as Alice. Create a document, add a heading, bold text and a list. Watch the status change to "Saved". Reload the page.
2. Click **Share**, enter `bob@draftspace.test`, choose Viewer.
3. On the dashboard, click **Import file** and choose a `.md` or `.txt` file.
4. In a private window, sign in as Bob. The shared document is under "Shared with me" and is read-only. Paste the URL of one of Alice's unshared documents: access is refused.
5. As Alice, change Bob to Editor. Bob reloads and can now edit.

## Status

**Working end to end:** create, rename, edit, autosave, reopen, delete; bold, italic, underline, headings, bulleted and numbered lists, quotes; `.txt` and `.md` import; sharing with viewer and editor roles, role change and revoke; separate owned and shared lists; Markdown export; registration and login; 54 automated tests.

**Not included (by choice):** real-time co-editing, comments, version history, `.docx` import, PDF export, share links.

**Known limitation:** if two people edit the same document at the same time, the last save wins.

**Next with another 2-4 hours:** conflict detection on save, version history with restore, unit tests for the autosave logic, `.docx` import. Details in [ARCHITECTURE.md](ARCHITECTURE.md).
