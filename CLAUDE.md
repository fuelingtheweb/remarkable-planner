# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A personal Laravel 13 app (PHP ^8.2) that renders a yearly planner as HTML and exports it to a PDF sized for a reMarkable tablet (596×795 px @ 226 DPI). Pages are configured via YAML, not the database.

## Common commands

- `php artisan serve` — run the dev web server
- `npm run dev` — Vite dev server for assets
- `npm run build` — build assets (required before generating the PDF, since the job loads the HTML view)
- `php artisan generate` — dispatches the `GeneratePdf` job; writes `storage/app/planner.pdf`
- `php artisan generate:tasks` — dispatches the `GenerateTasksPdf` job; writes `storage/app/tasks.pdf`
- `vendor/bin/phpunit` — full test suite; `vendor/bin/phpunit --filter MethodName` for a single test
- `vendor/bin/pint` — code style

PDF generation requires Chromium via `spatie/browsershot` (which depends on Puppeteer — see `node_modules/puppeteer`). Jobs hit `url('/all')` or `url('/tasks')` over HTTP, so the app must be reachable at `APP_URL` when generating.

## Architecture

### Routing and rendering flow
Routes (`routes/web.php`) are all GET except the PDF endpoint:
- `/{year?}` → `PlannerController@year` — year overview
- `/{year}/{month}/{day}` → `PlannerController@day` — single day with surrounding month
- `/all` → year view with **anchor mode** enabled (see below) — this is the URL Browsershot renders into the planner PDF
- `/tasks` → renders `storage/tasks.yml`; also the URL Browsershot renders into the tasks PDF
- `POST /generate-pdf` → dispatches the `GeneratePdf` job and returns `storage/app/planner.pdf` as a download (planner only — the tasks PDF has no HTTP trigger, use `php artisan generate:tasks`)

### The Calendar singleton and anchor mode
`App\Support\Calendar` is bound as a singleton (`app('calendar')`) in `AppServiceProvider`. It owns two pieces of cross-cutting state:

1. **Config** loaded once from `storage/calendar.yml` (see `storage/calendar-example.yml` for shape) — defines week start, per-weekday page templates, default todo lines, and recurring events keyed by `MM-DD`.
2. **Link mode**: `path()` returns either `/2026/05/17` (normal navigation) or `#2026/05/17` (anchor mode). Anchor mode is triggered by `useAnchors()` *or* by the request header `X-Printing-Pdf: true` (set by the `GeneratePdf` job). This lets the same Blade views serve as both a navigable website and a single self-linking PDF document.

Anything in `App\Support` (`Year`, `Month`, `Day`) uses the `InteractsWithCalendar` trait to read config and produce paths through the singleton. When working with these classes, never bypass `path()`/`anchor()` — that breaks PDF mode.

### Tasks list
`storage/tasks.yml` has shape `{title: string, tasks: [string|null|map]}`. The view tolerates each entry as:
- a string → printed as-is
- `null` (a bare `-` line in YAML) → blank gap row, no checkbox or underline
- a map (e.g. `- Groceries: $5`, which YAML parses as `{Groceries: $5}`) → rendered as `key: value` so users can write unquoted `key: value` lines naturally

Don't use `---` as a separator in YAML — it's the document-separator token and the parser will reject it. The list lives in a single `<x-viewport>`; if it overflows the page, Chromium paginates naturally.

### Day templates
`Day::pages()` returns the per-day pages defined under `days.<weekday>` in `calendar.yml`. Each page has a `template` (`todo`, `notes`, `blank`) and optional pre-filled `lines`. Lines are always padded to 22 entries except for `blank`. Templates are rendered by `resources/views/components/day.blade.php` and the icons under `resources/views/components/icons/`.

### PDF sizing
`GeneratePdf` hardcodes 596×795 px paper, derived from the reMarkable's 1404×1872 native pixels scaled from 226 DPI to 96 DPI. Don't change without recomputing.

## Notes

- `storage/calendar.yml` and `storage/tasks.yml` are user data, gitignored — copy from the `*-example.yml` files.
- Queue connection defaults to `sync` (see `.env.example`), so `GeneratePdf::dispatch()` runs inline. The PDF download in `GeneratePdfController` relies on this — switching queues would break it.
- The `database/migrations/` are the stock Laravel scaffolding; no domain tables exist. All state is in YAML.
