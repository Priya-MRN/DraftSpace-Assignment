# AI workflow note

## Tools

- **ChatGPT**: turning the brief into a first plan (scope, modules, schema, time budget).
- **Claude Code** (in VS Code): building the application, running it, and reviewing it. I used it as an orchestrator: one session wrote the code, and separate review agents with no stake in that code checked it.

## Where AI materially sped things up

- **Scaffolding and boilerplate**: migrations, models, policy, form requests, controllers, Vue pages and the Docker image. This is where most of the time saving was.
- **Test writing**: the permission matrix (no access / viewer / editor / owner against every action) is tedious by hand and was generated quickly.
- **Independent review**: after the first working version I ran three separate agents, each with a narrow job: a code and security review, a performance analysis, and a QA pass that compared the running app with the brief over real HTTP requests. They found problems the building session had missed (below).
- **Browser verification**: a scripted Chrome run of the whole journey (create, format, reload, share, sign in as the second user, import, export) that I could repeat after every fix.

## What I changed or rejected

- **The first plan's stack.** It proposed Laravel 11 and MySQL and hand-building authentication. I used the current Laravel Vue starter kit and PostgreSQL instead, to spend the time on the product.
- **A heavy multi-agent process.** I had drafted a workflow with separate planning, development, review, performance, remediation and validation teams for each of twelve modules. For a 4-6 hour task that is more ceremony than work, so I cut it to: build, then three independent reviewers, then fix, then re-verify.
- **Review suggestions I did not take.** Rate-limit tuning, moving sessions to Redis, pagination, and splitting the document body into its own table are written down as scale notes, not built. A suggestion to rewrite browser history after each save was replaced with a simpler fix (refetch the document when the page is reopened with Back).
- **Generated code that was wrong** and was caught by verification rather than by reading:
  - Toolbar buttons took focus from the editor, so the first characters typed after clicking Bold were lost. Found in the browser run.
  - Laravel's global string trimming stripped spaces at the edges of formatted text on save ("**bold** next" came back as "**bold**next"). Found in the browser run; now exempted and covered by a test.
  - The Markdown importer stored list items in a shape the editor's schema does not allow. The first tests only counted list items, so they passed. Found by the code review and by an export round-trip test; the sanitiser now repairs structure and the tests check the actual shape.
  - Opening a document with the browser's Back button showed the content from the first visit, and the next keystroke would have saved over newer work. Found by the code review.
  - A viewer clicking in a document triggered a save attempt and a misleading "no access" error. Found by the code review.
  - An import could succeed and then be too large to ever save. Found by the code review.

## How I verified

- **Automated tests**: 54 feature tests, run after every change set. Each bug above got a test where one was possible on the server.
- **Real browser run**: the scripted journey in Chrome, at desktop and phone widths, checking the saved HTML after reload and that the browser console had no errors.
- **Requirements check**: a QA agent mapped every line of the brief to evidence (a request it ran, or a file and line) and listed what was unmet.
- **Production parity**: the deployment image was built and run locally against PostgreSQL before deploying, because development and tests use SQLite.
- **Reading the code**: I reviewed the permission policy, the content sanitiser and the autosave logic myself, since those are the parts where a quiet mistake costs users their work or exposes someone else's.

AI wrote most of the first draft of the code. The decisions about scope, what "done" meant, which review findings mattered, and what to leave out were mine.
