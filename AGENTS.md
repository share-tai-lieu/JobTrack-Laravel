# JobTrack Laravel

Use the installed codebase-memory skill for structural codebase exploration. Verify missing results by reading the relevant files.

The implementation target is docs/07-BAO-CAO-THIET-KE-JOBTRACK.md. Keep all changes in this repository. The previous React project is reference material. Never use its database.

The local runtime lives in Docker Compose. Use `docker compose exec -T app php artisan` and `docker compose exec -T app composer` from the root. Laravel Boost is installed as a development dependency. Use Blade, Eloquent, Laravel validation, policies and PostgreSQL UUIDs. Render UI and user errors in Vietnamese.

Build assets with `npm run build`. Start `docker compose --profile test up -d --wait dbtest` before running `docker compose exec -T app php artisan test`. Only dbtest/jobtrack_test is disposable. Do not include .env, test screenshots, customer data, credentials or generated assets in Git.
