# Assistant Dépenses — Development Plan

## 1. Project Overview

Laravel application that lets a shopkeeper paste raw supplier-receipt text (often messy, in darija). An AI call (Groq, via the official `laravel/ai` SDK) extracts structured line items — label, quantity, price, category — guaranteed to match a fixed JSON schema. Extraction runs asynchronously in a queued Job so the UI never blocks. Results are validated, cast to typed Eloquent attributes, and persisted (`Recu hasMany Depense`). Users can browse receipts, see processing status (Pending/Processed/Failed), and filter expenses by category.

Core architectural decisions to implement:
- **Queue + Job** — AI calls are slow; never block the request/response cycle.
- **Form Request** — validate input text before spending an API call.
- **Eloquent Casts** — `enum` for category/status, `array`/`json` for raw AI payload — typed data end-to-end.
- **laravel/ai SDK** — abstracts the Groq provider behind config, structured output guaranteed by schema.

---

## 2. Features List

| # | Feature | Branch |
|---|---|---|
| F1 | Project Setup & Auth | `feature/setup-auth` |
| F2 | Reçus CRUD | `feature/recus-crud` |
| F3 | Queue & Job Infrastructure | `feature/queue-traitement` |
| F4 | AI Extraction (laravel/ai + Groq) | `feature/extraction-ia` |
| F5 | Dépenses Listing & Filtering | `feature/depenses-filtrage` |
| F6 | AI Workflow Artifacts (AGENTS.md, OpenSpec) | `feature/ai-workflow-specs` |
| F7 (bonus) | Image Upload Input | `feature/upload-image-recu` |
| F8 (bonus) | Pest Test with AI Fake | `feature/test-extraction-fake` |

---

## 3. Task Breakdown per Feature

### F1 — Project Setup & Auth

**Goal:** Bootable Laravel app with auth, ready for feature work.

- [ ] `composer create-project laravel/laravel assistant-depenses`
- [ ] Init git repo, push to GitHub, create `main` and `dev` branches
- [ ] Install Breeze: `composer require laravel/breeze --dev` → `php artisan breeze:install` (Blade stack)
- [ ] Run `npm install && npm run build`
- [ ] Configure `.env` (DB connection, `QUEUE_CONNECTION=database`)
- [ ] `php artisan migrate` (runs Breeze's user migration)
- [ ] Add `AGENTS.md` skeleton at repo root (commit #1, Day 1)
- [ ] Smoke test: register, login, logout manually

---

### F2 — Reçus CRUD

**Goal:** Full CRUD for `Recu`, status visible, relation to `Depense` in place.

- [ ] `php artisan make:model Recu -m`
  - Migration fields: `user_id`, `texte_source` (text), `statut` (string, default `en_attente`), `payload_brut` (json, nullable), `total_estime` (decimal, nullable), `devise` (string, nullable), timestamps
- [ ] `php artisan make:model Depense -m`
  - Migration fields: `recu_id`, `libelle`, `quantite` (int), `prix_unitaire` (decimal), `categorie` (string), timestamps
- [ ] Define `App\Enums\StatutRecu` (En attente / Traité / Échoué)
- [ ] Define `App\Enums\CategorieDepense` (Alimentaire / Boissons / Hygiène / Entretien / Autre)
- [ ] In `Recu` model: `protected $casts = ['statut' => StatutRecu::class, 'payload_brut' => 'array']`
- [ ] In `Depense` model: `protected $casts = ['categorie' => CategorieDepense::class]`
- [ ] Define relation: `Recu::depenses(): HasMany` and `Depense::recu(): BelongsTo`
- [ ] `php artisan make:policy RecuPolicy --model=Recu` — restrict to owner
- [ ] `php artisan make:controller RecuController --resource`
- [ ] Routes (`routes/web.php`), all named, wrapped in `auth` middleware group
- [ ] View: `recus/index.blade.php` — list with status badge + expense count (`withCount('depenses')`)
- [ ] View: `recus/show.blade.php` — source text, status, expense table
- [ ] View: `recus/create.blade.php` — textarea for pasted receipt text
- [ ] Implement `store()`, `show()`, `destroy()` in controller (cascade delete depenses on destroy, or `onDelete('cascade')` in migration)
- [ ] Verify eager loading on index (`Recu::with('depenses')` or `withCount`) — check with Debugbar for N+1

---

### F3 — Queue & Job Infrastructure

**Goal:** Submitting a receipt never blocks; extraction happens in background.

- [ ] Set `QUEUE_CONNECTION=database` in `.env`
- [ ] `php artisan queue:table` + `php artisan migrate`
- [ ] `php artisan make:job ExtraireDepensesDuRecu`
- [ ] Job constructor takes `Recu $recu`; `handle()` left as stub for now (filled in F4)
- [ ] In `RecuController@store`: after creating the `Recu` (status = `en_attente`), dispatch `ExtraireDepensesDuRecu::dispatch($recu)`
- [ ] Flash message "Reçu en cours de traitement" and redirect immediately
- [ ] Run worker locally: `php artisan queue:work` — confirm job is picked up
- [ ] Add `failed()` method on the Job to set `statut = échoué` on unrecoverable failure
- [ ] Add retry/backoff config (`$tries`, `$backoff`) on the Job class

---

### F4 — AI Extraction (laravel/ai + Groq)

**Goal:** Structured, schema-guaranteed extraction from receipt text, saved as typed `Depense` rows.

- [ ] `composer require laravel/ai`
- [ ] `php artisan vendor:publish --tag=ai-config` (or equivalent), set provider to `groq` in `config/ai.php`
- [ ] Add `GROQ_API_KEY` to `.env`
- [ ] Define the structured output schema (PHP class / array) matching the JSON contract:
  ```json
  {
    "articles": [{"libellé": "string", "quantité": "integer", "prix_unitaire": "number", "catégorie": "enum"}],
    "total_estimé": "number",
    "devise": "string"
  }
  ```
- [ ] `php artisan make:request StoreRecuRequest`
  - Rules: `texte_source` required, `string`, `min:10`, `max:5000`
  - Use this request in `RecuController@store` **before** dispatching the Job
- [ ] Implement `ExtraireDepensesDuRecu::handle()`:
  1. Call `laravel/ai` with the structured schema + `$recu->texte_source`
  2. On success: store raw response in `payload_brut`, loop `articles` → create `Depense` rows (cast applies category enum), set `total_estime`, `devise`, `statut = traité`
  3. On schema mismatch / API failure: catch exception, set `statut = échoué`, log error
- [ ] Add a `Depense` factory for testing/seeding
- [ ] Update `recus/show.blade.php` to render extracted depenses once status is `traité`, and an error state when `échoué`
- [ ] Manual test: paste a sample darija receipt, run `queue:work`, confirm DB rows

---

### F5 — Dépenses Listing & Filtering

**Goal:** Cross-receipt expense view, filterable by category.

- [ ] `php artisan make:controller DepenseController`
- [ ] Route: `GET /depenses` (named `depenses.index`), `auth` middleware
- [ ] Controller: query `Depense::whereHas('recu', fn($q) => $q->where('user_id', auth()->id()))`, eager-load `recu`
- [ ] Apply `?categorie=` filter via query string when present
- [ ] View: `depenses/index.blade.php` — table with libellé, quantité, prix_unitaire, catégorie (French label), filter dropdown (Alimentaire / Boissons / Hygiène / Entretien / Autre)
- [ ] `@forelse` with empty state
- [ ] Verify N+1 with Debugbar (eager-load `recu`)

---

### F6 — AI Workflow Artifacts

**Goal:** Meet the AI-assisted workflow grading criteria.

- [ ] Finalize `AGENTS.md` (agent instructions, project conventions, how to run/test)
- [ ] Install/initialize OpenSpec in the repo (`specs/` folder)
- [ ] Write 3 OpenSpec features minimum, e.g.:
  - `specs/extraction-ia/proposal.md`, `specs/extraction-ia/specs.md`, `specs/extraction-ia/tasks.md`
  - `specs/recus-crud/...`
  - `specs/queue-traitement/...`
- [ ] For each feature: run coding agent in **Plan mode** first, review the plan, then **Build mode**
- [ ] Ensure every commit touching AI-generated code mentions AI usage in the message (see Section 5)
- [ ] Commit `specs/` and `AGENTS.md`, push, confirm visible on GitHub

---

### F7 (Bonus) — Image Upload Input

- [ ] Add `image` nullable field/path handling on `Recu` (or separate column `chemin_image`)
- [ ] Extend `StoreRecuRequest`: accept either `texte_source` or an uploaded `image` (mutually required-without)
- [ ] Store upload via `Storage::disk('local')->put(...)`
- [ ] Pass image to `laravel/ai` using a multimodal-capable model/provider config
- [ ] Update create view with file input + preview

---

### F8 (Bonus) — Pest Test with AI Fake

- [ ] `php artisan pest:install` if not already
- [ ] `php artisan make:test ExtraireDepensesTest --pest`
- [ ] Use `laravel/ai`'s fake/mock to return a canned structured response
- [ ] Assert: Job runs, `Depense` rows created with expected count/category, `Recu->statut === Traité`
- [ ] Add a failure-path test: fake returns invalid schema → `statut === Échoué`
- [ ] `php artisan test` — confirm green, no real Groq call made

---

## 4. Git Branch Strategy

```
main                          ← stable, deployable
 └── dev                      ← integration branch, merge target for all features
      ├── feature/setup-auth
      ├── feature/recus-crud
      ├── feature/queue-traitement
      ├── feature/extraction-ia
      ├── feature/depenses-filtrage
      ├── feature/ai-workflow-specs
      ├── feature/upload-image-recu        (bonus)
      └── feature/test-extraction-fake     (bonus)
```

Workflow:
1. Branch every feature off `dev`: `git checkout dev && git checkout -b feature/x`
2. Commit small, logical steps (see Section 5)
3. Open PR `feature/x → dev`, merge after self-review
4. Merge `dev → main` at end of each day or at milestones (daily commit requirement)
5. Tag a release commit on `main` at the deadline

---

## 5. Commit Plan per Feature

> Mention AI usage explicitly where an agent generated or significantly assisted the code (e.g. `[AI]` prefix or trailing note).

**feature/setup-auth**
```
init laravel project
add breeze auth scaffolding [AI: agent generated breeze install steps]
configure env and database connection
add AGENTS.md skeleton
```

**feature/recus-crud**
```
init feature recus-crud
add recu and depense migrations
add StatutRecu and CategorieDepense enums [AI: enum boilerplate generated]
add recu hasMany depense relation
add RecuPolicy for ownership check
add RecuController CRUD actions
add recus index/show/create blade views
fix eager loading n+1 on recus index
```

**feature/queue-traitement**
```
init feature queue-traitement
configure database queue connection and jobs table
add make:job ExtraireDepensesDuRecu stub
dispatch job from RecuController store
add failed() handling on job for statut echoue
test queue worker processes dispatched job
```

**feature/extraction-ia**
```
init feature extraction-ia
require laravel/ai and configure groq provider
add StoreRecuRequest validation before ai call [AI: validation rules drafted by agent]
implement structured output schema for articles contract
implement ExtraireDepensesDuRecu handle logic [AI: agent generated first draft, adjusted error handling]
persist depenses from ai payload with casts
add failed/echoue state rendering in show view
fix authentication bug on recu ownership check
```

**feature/depenses-filtrage**
```
init feature depenses-filtrage
add DepenseController index with category filter
add depenses index view with forelse and empty state
fix n+1 on depenses listing via eager load recu
```

**feature/ai-workflow-specs**
```
init feature ai-workflow-specs
add openspec init and specs folder structure
add proposal/specs/tasks for extraction-ia [AI: drafted in plan mode, reviewed manually]
add proposal/specs/tasks for recus-crud
add proposal/specs/tasks for queue-traitement
finalize AGENTS.md with run/test instructions
```

**feature/upload-image-recu** (bonus)
```
init feature upload-image-recu
add image upload field to store request and migration
add storage disk handling for receipt images
wire multimodal call in extraction job [AI: agent adapted ai call for image input]
```

**feature/test-extraction-fake** (bonus)
```
init feature test-extraction-fake
add pest test using laravel/ai fake for success path
add pest test for invalid schema failure path
fix flaky assertion on depense count
```

---

## 6. Suggested Project Structure

```
assistant-depenses/
├── AGENTS.md
├── README.md
├── app/
│   ├── Enums/
│   │   ├── StatutRecu.php
│   │   └── CategorieDepense.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── RecuController.php
│   │   │   └── DepenseController.php
│   │   ├── Requests/
│   │   │   └── StoreRecuRequest.php
│   ├── Jobs/
│   │   └── ExtraireDepensesDuRecu.php
│   ├── Models/
│   │   ├── Recu.php
│   │   └── Depense.php
│   ├── Policies/
│   │   └── RecuPolicy.php
│   └── Services/
│       └── ExtractionSchema.php        # structured output schema definition
├── config/
│   └── ai.php                          # laravel/ai provider config (groq)
├── database/
│   ├── migrations/
│   │   ├── xxxx_create_recus_table.php
│   │   ├── xxxx_create_depenses_table.php
│   │   └── xxxx_create_jobs_table.php
│   └── factories/
│       └── DepenseFactory.php
├── resources/
│   └── views/
│       ├── recus/
│       │   ├── index.blade.php
│       │   ├── show.blade.php
│       │   └── create.blade.php
│       └── depenses/
│           └── index.blade.php
├── routes/
│   └── web.php
├── specs/                              # OpenSpec: proposal/specs/tasks per feature
│   ├── extraction-ia/
│   ├── recus-crud/
│   └── queue-traitement/
└── tests/
    └── Feature/
        └── ExtraireDepensesTest.php
```

---

## Suggested Build Order (Day-by-Day)

| Day | Focus |
|---|---|
| 1 | F1 Setup & Auth, `AGENTS.md` commit, repo + branches created |
| 2 | F2 Reçus CRUD complete, F3 Queue infra stubbed |
| 3 | F4 AI Extraction working end-to-end with real Groq call |
| 4 | F5 Dépenses filtering, F6 OpenSpec specs written/backfilled, Debugbar N+1 check |
| 5 | Bonus (F7/F8) if time allows, polish, final commits, demo rehearsal |
