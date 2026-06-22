# Assistant Dépenses — tasks.md

## F1 — Project Setup & Auth
- [ ] `composer create-project laravel/laravel assistant-depenses`
- [ ] Init git repo, push to GitHub
- [ ] Create `main` branch
- [ ] Create `dev` branch from `main`
- [ ] Create `feature/setup-auth` branch from `dev`
- [ ] Install Breeze: `composer require laravel/breeze --dev`
- [ ] Run `php artisan breeze:install` (Blade stack)
- [ ] Run `npm install && npm run build`
- [ ] Configure `.env` (DB credentials)
- [ ] Set `QUEUE_CONNECTION=database` in `.env`
- [ ] Run `php artisan migrate`
- [ ] Create `AGENTS.md` skeleton at repo root
- [ ] Commit and push `feature/setup-auth`
- [ ] Manually test register / login / logout
- [ ] Open PR `feature/setup-auth → dev`, merge

## F2 — Reçus CRUD
- [ ] Create `feature/recus-crud` branch from `dev`
- [ ] `php artisan make:model Recu -m`
- [ ] Add migration fields to `recus`: `user_id`, `texte_source`, `statut`, `payload_brut`, `total_estime`, `devise`, timestamps
- [ ] `php artisan make:model Depense -m`
- [ ] Add migration fields to `depenses`: `recu_id`, `libelle`, `quantite`, `prix_unitaire`, `categorie`, timestamps
- [ ] Run `php artisan migrate`
- [ ] Create `App\Enums\StatutRecu` (En attente / Traité / Échoué)
- [ ] Create `App\Enums\CategorieDepense` (Alimentaire / Boissons / Hygiène / Entretien / Autre)
- [ ] Add `$casts` on `Recu`: `statut` → enum, `payload_brut` → array
- [ ] Add `$casts` on `Depense`: `categorie` → enum
- [ ] Add `Recu::depenses()` HasMany relation
- [ ] Add `Depense::recu()` BelongsTo relation
- [ ] Set `onDelete('cascade')` on `depenses.recu_id` foreign key (or handle in controller)
- [ ] `php artisan make:policy RecuPolicy --model=Recu`
- [ ] Implement ownership checks in `RecuPolicy`
- [ ] `php artisan make:controller RecuController --resource`
- [ ] Add named routes for `recus` resource, wrapped in `auth` middleware
- [ ] Implement `index()` with `withCount('depenses')`
- [ ] Implement `store()`
- [ ] Implement `show()` with eager-loaded `depenses`
- [ ] Implement `destroy()`
- [ ] Create `resources/views/recus/index.blade.php` (status badge, expense count, `@forelse`)
- [ ] Create `resources/views/recus/create.blade.php` (textarea for receipt text)
- [ ] Create `resources/views/recus/show.blade.php` (source text, status, expenses table)
- [ ] Add `@csrf` to all forms
- [ ] Install/enable Debugbar
- [ ] Verify zero N+1 on `recus/index` with Debugbar
- [ ] Commit and push `feature/recus-crud`
- [ ] Open PR `feature/recus-crud → dev`, merge

## F3 — Queue & Job Infrastructure
- [ ] Create `feature/queue-traitement` branch from `dev`
- [ ] `php artisan queue:table`
- [ ] `php artisan migrate`
- [ ] `php artisan make:job ExtraireDepensesDuRecu`
- [ ] Add `Recu $recu` to Job constructor
- [ ] Leave `handle()` as stub (filled in F4)
- [ ] In `RecuController@store`: set new `Recu` status to `en_attente`
- [ ] Dispatch `ExtraireDepensesDuRecu::dispatch($recu)` after creation
- [ ] Flash "Reçu en cours de traitement" message and redirect immediately
- [ ] Add `$tries` and `$backoff` properties on the Job
- [ ] Implement `failed()` method on Job → set `statut = échoué`
- [ ] Run `php artisan queue:work` locally and confirm job picked up
- [ ] Commit and push `feature/queue-traitement`
- [ ] Open PR `feature/queue-traitement → dev`, merge

## F4 — AI Extraction (laravel/ai + Groq)
- [ ] Create `feature/extraction-ia` branch from `dev`
- [ ] `composer require laravel/ai`
- [ ] Publish AI config (`config/ai.php`)
- [ ] Set provider to `groq` in `config/ai.php`
- [ ] Add `GROQ_API_KEY` to `.env`
- [ ] Define structured output schema matching the JSON contract (`articles[]`, `total_estimé`, `devise`)
- [ ] `php artisan make:request StoreRecuRequest`
- [ ] Add validation rules: `texte_source` required, string, `min:10`, `max:5000`
- [ ] Apply `StoreRecuRequest` in `RecuController@store` (before dispatching Job)
- [ ] Implement `ExtraireDepensesDuRecu::handle()` step 1: call `laravel/ai` with schema + `texte_source`
- [ ] Implement step 2 (success path): store raw response in `payload_brut`
- [ ] Implement step 3 (success path): loop `articles`, create `Depense` rows
- [ ] Implement step 4 (success path): set `total_estime`, `devise`, `statut = traité`
- [ ] Implement failure path: catch exception/schema mismatch, set `statut = échoué`, log error
- [ ] Add `DepenseFactory`
- [ ] Update `recus/show.blade.php` to render extracted depenses when `traité`
- [ ] Update `recus/show.blade.php` to render error state when `échoué`
- [ ] Manual test: paste sample darija receipt, run `queue:work`, verify DB rows
- [ ] Commit and push `feature/extraction-ia`
- [ ] Open PR `feature/extraction-ia → dev`, merge

## F5 — Dépenses Listing & Filtering
- [ ] Create `feature/depenses-filtrage` branch from `dev`
- [ ] `php artisan make:controller DepenseController`
- [ ] Add named route `GET /depenses` (`depenses.index`), `auth` middleware
- [ ] Implement query: depenses where `recu.user_id = auth()->id()`, eager-load `recu`
- [ ] Add `?categorie=` filter handling
- [ ] Create `resources/views/depenses/index.blade.php` (table: libellé, quantité, prix_unitaire, catégorie)
- [ ] Add category filter dropdown to view
- [ ] Add `@forelse` with empty state
- [ ] Verify zero N+1 on `depenses/index` with Debugbar
- [ ] Commit and push `feature/depenses-filtrage`
- [ ] Open PR `feature/depenses-filtrage → dev`, merge

## F6 — AI Workflow Artifacts
- [ ] Create `feature/ai-workflow-specs` branch from `dev`
- [ ] Finalize `AGENTS.md` (conventions, run/test instructions)
- [ ] Initialize OpenSpec in the repo (`specs/` folder)
- [ ] Write `specs/extraction-ia/proposal.md`
- [ ] Write `specs/extraction-ia/specs.md`
- [ ] Write `specs/extraction-ia/tasks.md`
- [ ] Write `specs/recus-crud/proposal.md`, `specs.md`, `tasks.md`
- [ ] Write `specs/queue-traitement/proposal.md`, `specs.md`, `tasks.md`
- [ ] Run coding agent in Plan mode for each feature before Build mode
- [ ] Confirm AI-usage mentions present in relevant commit messages
- [ ] Commit and push `feature/ai-workflow-specs`
- [ ] Open PR `feature/ai-workflow-specs → dev`, merge

## F7 (Bonus) — Image Upload Input
- [ ] Create `feature/upload-image-recu` branch from `dev`
- [ ] Add nullable `chemin_image` column to `recus` migration
- [ ] Extend `StoreRecuRequest`: accept `texte_source` OR `image` (required-without rule)
- [ ] Store uploaded file via `Storage::disk('local')->put(...)`
- [ ] Add file input + preview to `recus/create.blade.php`
- [ ] Configure multimodal-capable model in `config/ai.php`
- [ ] Update `ExtraireDepensesDuRecu::handle()` to pass image to `laravel/ai` when present
- [ ] Manual test: upload receipt photo, confirm extraction works
- [ ] Commit and push `feature/upload-image-recu`
- [ ] Open PR `feature/upload-image-recu → dev`, merge

## F8 (Bonus) — Pest Test with AI Fake
- [ ] Create `feature/test-extraction-fake` branch from `dev`
- [ ] `php artisan pest:install` (if not already installed)
- [ ] `php artisan make:test ExtraireDepensesTest --pest`
- [ ] Write success-path test using `laravel/ai` fake (canned structured response)
- [ ] Assert `Depense` rows created with expected count/category
- [ ] Assert `Recu->statut === Traité`
- [ ] Write failure-path test: fake returns invalid schema
- [ ] Assert `Recu->statut === Échoué`
- [ ] Run `php artisan test`, confirm all green, no real Groq call made
- [ ] Commit and push `feature/test-extraction-fake`
- [ ] Open PR `feature/test-extraction-fake → dev`, merge

## Final
- [ ] Merge `dev → main`
- [ ] Confirm minimum 15 commits with explicit messages + AI-usage mentions
- [ ] Confirm daily commits across the 5 days
- [ ] Confirm `specs/` folder committed and visible on GitHub
- [ ] Confirm `README.md` complete
- [ ] Confirm MCD & MLD submitted
- [ ] Rehearse live demo


# MCD and MLD # Assistant Dépenses — MCD & MLD

## MCD (Modèle Conceptuel de Données)

### Entités

```
UTILISATEUR
  - id_utilisateur
  - nom
  - email
  - mot_de_passe

REÇU
  - id_reçu
  - texte_source
  - statut (en_attente / traité / échoué)
  - payload_brut
  - total_estimé
  - devise
  - date_création

DÉPENSE
  - id_dépense
  - libellé
  - quantité
  - prix_unitaire
  - catégorie (alimentaire / boissons / hygiène / entretien / autre)
```

### Associations et cardinalités

```
UTILISATEUR (1,N) ────── POSSÉDER ────── (1,1) REÇU

REÇU (1,1) ────── CONTENIR ────── (0,N) DÉPENSE
```

- Un `UTILISATEUR` possède 1 à N `REÇU` ; un `REÇU` appartient à exactement 1 `UTILISATEUR`.
- Un `REÇU` contient 0 à N `DÉPENSE` (0 tant qu'il n'est pas encore traité) ; une `DÉPENSE` appartient à exactement 1 `REÇU`.
- Aucune association n'est porteuse d'attribut ; aucune cardinalité N,N — pas de table de jointure nécessaire.

---

## MLD (Modèle Logique de Données)

```
UTILISATEUR (
  id_utilisateur  : INT, PK, auto-increment
  nom             : VARCHAR(255)
  email           : VARCHAR(255), UNIQUE
  mot_de_passe    : VARCHAR(255)
  created_at      : TIMESTAMP
  updated_at      : TIMESTAMP
)

REÇU (
  id_reçu         : INT, PK, auto-increment
  id_utilisateur  : INT, FK → UTILISATEUR(id_utilisateur)
  texte_source    : TEXT
  statut          : ENUM('en_attente','traité','échoué')
  payload_brut    : JSON, nullable
  total_estimé    : DECIMAL(10,2), nullable
  devise          : VARCHAR(10), nullable
  created_at      : TIMESTAMP
  updated_at      : TIMESTAMP
)

DÉPENSE (
  id_dépense      : INT, PK, auto-increment
  id_reçu         : INT, FK → REÇU(id_reçu), ON DELETE CASCADE
  libellé         : VARCHAR(255)
  quantité        : INT
  prix_unitaire   : DECIMAL(10,2)
  catégorie       : ENUM('alimentaire','boissons','hygiène','entretien','autre')
  created_at      : TIMESTAMP
  updated_at      : TIMESTAMP
)
```

### Règles de passage MCD → MLD

- `UTILISATEUR (1,N) — POSSÉDER — REÇU (1,1)` → la clé `id_utilisateur` migre côté `REÇU` (le côté `1,1` porte la clé étrangère).
- `REÇU (1,1) — CONTENIR — DÉPENSE (0,N)` → la clé `id_reçu` migre côté `DÉPENSE`.
- Pas de table de jointure : aucune association porteuse d'attribut, aucune cardinalité (N,N).

---

## Mermaid ERD (pour rendu visuel / documentation)

```mermaid
erDiagram
  UTILISATEUR ||--o{ RECU : possede
  RECU ||--o{ DEPENSE : contient
  UTILISATEUR {
    int id_utilisateur PK
    string nom
    string email
    string mot_de_passe
  }
  RECU {
    int id_reçu PK
    int id_utilisateur FK
    text texte_source
    string statut
    json payload_brut
    decimal total_estime
    string devise
  }
  DEPENSE {
    int id_depense PK
    int id_reçu FK
    string libelle
    int quantite
    decimal prix_unitaire
    string categorie
  }
```