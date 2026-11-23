|#|link|
|---|---|
|prod deployment       |https://acadence.com|
|Figma mockup/prototype|https://figma.com|
|database schema       |https://dbdiagram.io/d/ai-powered-faculty-workload-and-scheduler-system-6ac46d940f25a52d019d1350|
|documentation         |https://drive.google.com/drive/folders/1oXvrXGpmA5MKSm6wFZXK-nCXVdBuatdc?usp=sharing|

# Quick start

Copy `backend/.env.example` to `backend/.env` on a new checkout. The example targets the local PostgreSQL `app` database. Docker Compose sets the internal hostname for the PHP containers.

```bash
cd backend
docker compose -f compose.dev.yaml up --build -d
docker compose -f compose.dev.yaml exec workspace php artisan key:generate
docker compose -f compose.dev.yaml exec workspace php artisan migrate --seed
```

The API health endpoint is `http://localhost:90/api/v1/up`. Start the frontend from `frontend` with `npm install` and `npm run dev`.

When running Laravel directly on the host, enable PHP's `pdo_pgsql` extension and set `DB_PORT` to the published PostgreSQL port if it differs from `5432`. Set the deployment environment's PostgreSQL credentials and `DB_HOST` before migrating. For the bundled production Compose database, the internal hostname is `postgres` and its port is `5432`.

## Tests

`composer test` runs the suite against the isolated PostgreSQL database `app_testing`. Start the Compose `postgres-testing` service and run the command from `backend` on the host, or from the Compose `workspace` container. The host port defaults to `5433`. Set `DB_TEST_*` for an alternate dedicated test instance. Tests reset the database, so keep these settings separate from development and production.

Switching from a local SQLite database leaves `backend/database/database.sqlite` in place. PostgreSQL migrations initialize the schema. Existing SQLite records need a separate transfer if you want them in PostgreSQL.
