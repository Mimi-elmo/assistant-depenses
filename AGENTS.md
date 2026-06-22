# Assistant Dépenses — AGENTS.md

## Project
Laravel 13 app — receipt text extraction via AI (Groq/laravel-ai).

## Branches
- `main` — stable
- `dev` — integration branch
- `feature/*` — feature branches, branched from `dev`

## Commands
- `php artisan serve` — start dev server
- `php artisan queue:work` — process jobs
- `php artisan migrate` — run migrations
- `npm run build` — build frontend assets
- `php artisan test` — run tests

## Conventions
- Commits: prefix type (feat/fix/chore/docs)
- AI-generated code: add `[AI]` in commit message
- Always PR into `dev`, merge `dev` into `main` at milestones

## Project Structure (planned)
- `app/Models/` — Recu, Depense
- `app/Enums/` — StatutRecu, CategorieDepense
- `app/Jobs/` — ExtraireDepensesDuRecu
- `app/Http/Controllers/` — RecuController, DepenseController
- `resources/views/recus/`, `resources/views/depenses/`
- `specs/` — OpenSpec docs
