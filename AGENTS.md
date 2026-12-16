# AGENTS.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

## Common commands

### Install / first-time setup
- Install PHP deps:
  - `composer install`
- Install JS deps / build tooling:
  - `npm install`
- Create DB schema + seed baseline data:
  - `php artisan migrate --seed`
    - Seeds include a default admin user via `database/seeders/AdminUserSeeder.php`:
      - email: `admin@example.com`
      - password: `password123`
- Serve uploaded photos/GPX from the `public` disk:
  - `php artisan storage:link`

### Run locally
- Run the full dev stack (Laravel server + queue listener + logs + Vite):
  - `composer dev`
    - Runs `php artisan serve`, `php artisan queue:listen --tries=1`, `php artisan pail --timeout=0`, and `npm run dev` concurrently (see `composer.json`).
- Run pieces individually:
  - App server: `php artisan serve`
  - Frontend dev server: `npm run dev`

### Build assets
- Production build (Vite):
  - `npm run build`

### Format / lint
- PHP formatting (Laravel Pint):
  - Check: `./vendor/bin/pint --test`
  - Fix: `./vendor/bin/pint`

### Tests
- Run all tests:
  - `composer test` (clears config then runs `php artisan test`)
  - or directly: `php artisan test`
- Run a single test file:
  - `php artisan test tests/Feature/SomeTest.php`
  - `php artisan test tests/Unit/SomeTest.php`
- Run a single test by name/pattern:
  - `php artisan test --filter SomeTest`

### Operational / maintenance artisan commands
- Clean temporary GPX preview uploads (public disk `gpx/temp`, older than 1 hour):
  - `php artisan gpx:clean-temp`
- Scrape events from SmithersEvents.com:
  - `php artisan events:scrape`
  - `php artisan events:scrape --debug`
  - `php artisan events:scrape --force` (truncates existing events first)
- Migrate existing trails to set location_type (one-time migration):
  - `php artisan trails:migrate-location-type --dry-run` (preview changes)
  - `php artisan trails:migrate-location-type` (apply changes with confirmation)
  - `php artisan trails:migrate-location-type --force` (apply without confirmation)

## High-level architecture

### Framework + entrypoints
- Laravel 12 app.
- Route registration + middleware aliases are configured in `bootstrap/app.php`.
- HTTP routes:
  - Public + admin web routes: `routes/web.php`
  - JSON API routes used by the map/admin route builder: `routes/api.php`

### Core domains

#### Trails & Fishing Lakes (public site, interactive map, and admin CRUD)
- Main model: `app/Models/Trail.php`
  - Supports two location types: `trail` and `fishing_lake` (via `location_type` enum)
  - Two geometry types: `linestring` (multi-point routes) and `point` (single location)
  - Key geo fields are JSON arrays:
    - `start_coordinates`: `[lat, lng]`
    - `end_coordinates`: `[lat, lng] | null`
    - `route_coordinates`: `[[lat, lng], ...]` for trails, `[[lat, lng]]` for fishing lakes (single-point array)
  - Trail-specific fields (nullable): `difficulty_level`, `distance_km`, `elevation_gain_m`, `estimated_time_hours`, `trail_type`
  - Fishing lake-specific fields: `fishing_location` (text), `fishing_distance_from_town`, `fish_species` (JSON array), `best_fishing_time`, `best_fishing_season`
  - Helper methods: `isFishingLake()`, `isTrail()`, `getFishSpeciesList()`
  - Media/feature relationships are surfaced through `media()`, `features()`, and `generalMedia()`.
- Public pages are served by `app/Http/Controllers/TrailController.php`:
  - `/` (featured trails)
  - `/trails` listing + filtering
  - `/map` interactive Leaflet map (shows both trails and fishing lakes with different icons)
  - API endpoints:
    - `GET /api/trails` powers the public map (returns normalized coordinates, media, highlights, activities, location_type).
- Admin CRUD + the trail builder live in `app/Http/Controllers/Admin/AdminTrailController.php` and Blade views under `resources/views/admin/trails/`.
  - Conditional validation: trails require GPX/route data, fishing lakes require point coordinates
  - Admin forms use Alpine.js to show/hide sections based on location_type
  - Fishing lake creation uses `resources/js/PointPicker.js` for single-point map picker with search (Nominatim API)

#### GPX upload + auto-calculations
- GPX parsing/calculation is centralized in `app/Services/GpxService.php` (phpGPX):
  - Calculates distance (Haversine), elevation gain, and estimated time.
  - Simplifies long tracks (reduces to ~500 points) for `route_coordinates` storage/rendering.
- Storage conventions (public disk):
  - Permanent GPX uploads: `storage/app/public/gpx/`
  - Temp preview/compare uploads: `storage/app/public/gpx/temp/`
- Trail GPX metadata fields are added in `database/migrations/2025_10_13_083808_add_gpx_fields_to_trails_table.php`:
  - `gpx_raw_data`, `gpx_calculated_*`, `data_source` (`manual`/`gpx`/`mixed`), `gpx_uploaded_at`.
- Admin GPX endpoints (see `routes/web.php`):
  - `POST /admin/trails/gpx/preview` → `AdminTrailController@previewGpx`
  - `POST /admin/trails/{trail}/gpx/compare` → `AdminTrailController@compareGpx`

#### Smart routing + elevation profile (admin route builder)
- The admin trail builder (inlined JS inside `resources/views/admin/trails/create.blade.php` and `resources/views/admin/trails/edit.blade.php`) calls JSON endpoints to compute route segments and elevations:
  - `POST /api/calculate-route`:
    - Uses `app/Services/RouteService.php` to call OpenRouteService (foot-walking profile).
    - Requires `OPENROUTESERVICE_API_KEY` (see `config/services.php`).
  - `POST /api/elevation-profile`:
    - Uses `RouteService::getElevationProfile()` which calls OpenTopoData (no API key).

#### Public interactive map
- The map page (`resources/views/map.blade.php`) contains a large inlined JS implementation (`EnhancedTrailMap`) that:
  - Initializes Leaflet and manages filters (season, distance, difficulty, advanced filters).
  - Fetches trails via `GET /api/trails?...`.
  - Fetches facilities via `GET /api/facilities`.
- Shared frontend entrypoint is minimal (`resources/js/app.js`): Alpine + Leaflet globals + Leaflet CSS.

#### Events
- Events are stored in `app/Models/Event.php` and rendered by `app/Http/Controllers/EventsController.php`.
- Scraping:
  - Artisan command: `app/Console/Commands/ScrapeSmithersEvents.php`.
  - There is also a scraper service implementation at `app/Services/SmithersEventsScraper.php`.
- Scheduling:
  - `routes/console.php` schedules `events:scrape --force` daily at 02:00 and appends output to `storage/logs/scraper.log`.

#### Scheduled maintenance
- Scheduler registration lives in `bootstrap/app.php` and `routes/console.php`.
- Currently scheduled:
  - `gpx:clean-temp` hourly (`bootstrap/app.php`).
  - `events:scrape --force` daily at 02:00 (`routes/console.php`).

### Auth/admin
- Admin gating is via `is_admin` on `users` (see `app/Models/User.php`) and `App\Http\Middleware\AdminMiddleware`.
- Admin routes are under the `/admin` prefix in `routes/web.php`.

## Repo-specific docs
- `ADMIN_GUIDE.md`: how to use the admin GPX upload / auto-calculator flows.
- `TESTING_CHECKLIST.md`: manual QA checklist for GPX upload + map integration edge cases.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to enhance the user's satisfaction building Laravel applications.

## Foundational Context
This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.3.32
- laravel/framework (LARAVEL) - v12
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- laravel/socialite (SOCIALITE) - v5
- laravel/mcp (MCP) - v0
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- phpunit/phpunit (PHPUNIT) - v11
- alpinejs (ALPINEJS) - v3
- tailwindcss (TAILWINDCSS) - v3

## Conventions
- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts
- Do not create verification scripts or tinker when tests cover that functionality and prove it works. Unit and feature tests are more important.

## Application Structure & Architecture
- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling
- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Replies
- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files
- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

## Laravel Boost
- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan
- Use the `list-artisan-commands` tool when you need to call an Artisan command to double-check the available parameters.

## URLs
- Whenever you share a project URL with the user, you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain/IP, and port.

## Tinker / Debugging
- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool
- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)
- Boost comes with a powerful `search-docs` tool you should use before any other approaches when dealing with Laravel or Laravel ecosystem packages. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- The `search-docs` tool is perfect for all Laravel-related packages, including Laravel, Inertia, Livewire, Filament, Tailwind, Pest, Nova, Nightwatch, etc.
- You must use this tool to search for Laravel ecosystem documentation before falling back to other approaches.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic-based queries to start. For example: `['rate limiting', 'routing rate limiting', 'routing']`.
- Do not add package names to queries; package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax
- You can and should pass multiple queries at once. The most relevant results will be returned first.

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'.
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit".
3. Quoted Phrases (Exact Position) - query="infinite scroll" - words must be adjacent and in that order.
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit".
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms.

=== php rules ===

## PHP

- Always use curly braces for control structures, even if it has one line.

### Constructors
- Use PHP 8 constructor property promotion in `__construct()`.
    - <code-snippet>public function __construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters unless the constructor is private.

### Type Declarations
- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php">
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
</code-snippet>

## Comments
- Prefer PHPDoc blocks over inline comments. Never use comments within the code itself unless there is something very complex going on.

## PHPDoc Blocks
- Add useful array shape type definitions for arrays when appropriate.

## Enums
- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

=== herd rules ===

## Laravel Herd

- The application is served by Laravel Herd and will be available at: `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate URLs for the user to ensure valid URLs.
- You must not run any commands to make the site available via HTTP(S). It is always available through Laravel Herd.

=== tests rules ===

## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

## Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database
- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries.
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation
- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `php artisan make:model`.

### APIs & Eloquent Resources
- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

### Controllers & Validation
- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

### Queues
- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization
- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation
- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration
- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing
- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error
- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== laravel/v12 rules ===

## Laravel 12

- Use the `search-docs` tool to get version-specific documentation.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

### Laravel 12 Structure
- In Laravel 12, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- The `app\Console\Kernel.php` file no longer exists; use `bootstrap/app.php` or `routes/console.php` for console configuration.
- Console commands in `app/Console/Commands/` are automatically available and do not require manual registration.

### Database
- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models
- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

## Laravel Pint Code Formatter

- You must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

## PHPUnit

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `php artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should test all of the happy paths, failure paths, and weird paths.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files; these are core to the application.

### Running Tests
- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).

=== tailwindcss/core rules ===

## Tailwind CSS

- Use Tailwind CSS classes to style HTML; check and use existing Tailwind conventions within the project before writing your own.
- Offer to extract repeated patterns into components that match the project's conventions (i.e. Blade, JSX, Vue, etc.).
- Think through class placement, order, priority, and defaults. Remove redundant classes, add classes to parent or child carefully to limit repetition, and group elements logically.
- You can use the `search-docs` tool to get exact examples from the official documentation when needed.

### Spacing
- When listing items, use gap utilities for spacing; don't use margins.

<code-snippet name="Valid Flex Gap Spacing Example" lang="html">
    <div class="flex gap-8">
        <div>Superior</div>
        <div>Michigan</div>
        <div>Erie</div>
    </div>
</code-snippet>

### Dark Mode
- If existing pages and components support dark mode, new pages and components must support dark mode in a similar way, typically using `dark:`.

=== tailwindcss/v3 rules ===

## Tailwind CSS 3

- Always use Tailwind CSS v3; verify you're using only classes supported by this version.
</laravel-boost-guidelines>
