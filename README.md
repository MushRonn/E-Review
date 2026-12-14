# E-Review Improvement Roadmap

Prioritized work based on the current repository review. Complete the data and schema work before using real accounts or deploying the application.

## 1. Protect credentials and user data

- [x] Remove the web-accessible administrator provisioning script and its hard-coded credential.
- [x] Remove personal records and password hashes from tracked SQL exports. Add synthetic development seed data before local testing.
- [x] Read database connection settings from the server environment and ignore local environment files; keep only a placeholder `.env.example` in source control.
- [ ] Rotate the exposed administrator credential if it has ever been used, and remove sensitive objects from existing Git history before sharing the repository further.
- [ ] Do not try to hide API endpoint URLs. Protect endpoints with server-side authentication, authorization, input validation, and rate limits where appropriate.
- [x] Remove profile uploads and generated certificates from source control. Keep only intentional static assets, such as the certificate template.
- [ ] Disable detailed error display in production and log diagnostic information privately.

## 2. Create a consistent database

- [ ] Reconcile the `ereviewdb` connection setting with SQL exports labeled `user_db`.
- [ ] Compare the application queries with the exports: several required tables and columns are absent or use inconsistent names.
- [ ] Consolidate duplicate or overlapping exports, including quiz-result tables, into one canonical schema.
- [ ] Replace full database dumps with ordered migrations and separate synthetic seed data.
- [ ] Add and verify foreign keys, unique constraints, indexes, and transaction handling. Document backup and restore procedures.
- [ ] Use a dedicated database account with only the permissions the application requires.

## 3. Restructure the application

- [ ] Replace the catch-all `PHP FORM/` directory with clear boundaries for public entry points, application code, configuration, database changes, and tests.
- [ ] Move private configuration and application code outside the public web root where the deployment environment permits.
- [ ] Share database access, authentication and authorization, input validation, output escaping, and response formatting instead of reimplementing them in individual pages and handlers.
- [ ] Consolidate duplicate login and progress workflows; standardize route names, HTTP methods, response formats, and naming conventions.
- [ ] Separate page presentation from business and database logic; move inline JavaScript and CSS into maintained asset files.
- [ ] Decide whether to implement or remove the empty `admin/messages.php` and `user/progress.php` pages. Replace or remove the zero-byte certificate font files.

### Suggested target layout

```text
public/                  Web entry points and public assets
src/                     Shared PHP application code
  Controller/
  Repository/
  Security/
  Service/
  View/
config/                  Environment-based configuration
database/
  migrations/
  seeds/
storage/                 Uploads and generated files; not committed
tests/                   Automated tests
```

## 4. Enforce security on the server

- [ ] Apply user and administrator authorization to every protected page and state-changing endpoint.
- [ ] Add CSRF protection, secure session cookie settings, and session ID regeneration after authentication.
- [ ] Validate all input on the server, use prepared statements, and consistently escape output.
- [ ] Validate uploads by content and size, generate safe filenames, and store files where they cannot be executed as scripts.
- [ ] Make quiz eligibility and scoring decisions on the server; do not trust client-side progress or submitted scores.
- [ ] Treat browser code execution as untrusted. Isolate code previews and never use client-side lesson locking as an authorization control.

## 5. Add repeatable verification

- [ ] Choose and document supported PHP and database versions and required PHP extensions.
- [ ] Add PHP syntax/static checks, JavaScript linting, and automated tests for login, permissions, progress, quiz scoring, uploads, and certificate access.
- [ ] Verify a clean setup from migrations and seed data; test backup and restore.
- [ ] Add deployment configuration, private error logging, and a release checklist.
- [ ] Review accessibility, responsive layouts, and user-facing error states after the application structure is stable.
