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

Compose starts and restarts the `queue-worker` service automatically for workload generation and queued exports. After changing backend environment settings, run `docker compose -f compose.dev.yaml up -d php-fpm queue-worker` to refresh both services.

The API health endpoint is `http://localhost:90/api/v1/up`. Start the frontend from `frontend` with `npm install` and `npm run dev`.

When running Laravel directly on the host, enable PHP's `pdo_pgsql` extension and set `DB_PORT` to the published PostgreSQL port if it differs from `5432`. Set the deployment environment's PostgreSQL credentials and `DB_HOST` before migrating. For the bundled production Compose database, the internal hostname is `postgres` and its port is `5432`.

## Tests

`composer test` runs the suite against the isolated PostgreSQL database `app_testing`. Start the Compose `postgres-testing` service and run the command from `backend` on the host, or from the Compose `workspace` container. The host port defaults to `5433`. Set `DB_TEST_*` for an alternate dedicated test instance. Tests reset the database, so keep these settings separate from development and production.

Switching from a local SQLite database leaves `backend/database/database.sqlite` in place. PostgreSQL migrations initialize the schema. Existing SQLite records need a separate transfer if you want them in PostgreSQL.

## Schedule generation providers

On **Generate Workload**, select **AI API (OpenAI)**, **AI API (DeepSeek)**, or **Local LLM (Ollama)**. The generation endpoint accepts `provider` values `openai`, `deepseek`, and `ollama`. Requests that omit the provider default to OpenAI. Every provider uses the same draft validation and workload-limit warnings.

Configure OpenAI with `SCHEDULE_GENERATION_API_KEY` and `SCHEDULE_GENERATION_MODEL` in `backend/.env`. Configure Ollama with `SCHEDULE_GENERATION_OLLAMA_MODEL` and `SCHEDULE_GENERATION_OLLAMA_URL`. An empty model leaves that option unavailable. Use `http://127.0.0.1:11434` when Laravel and Ollama run directly on the same host, or `http://ollama:11434` for the Compose service.

For DeepSeek, select **AI API (DeepSeek)** and enter an API key for each run. Laravel encrypts the key for the queue using the deployment's APP_KEY. Use the same APP_KEY in the API and queue worker. The default model is `deepseek-v4-pro`, configurable with `DEEPSEEK_MODEL` in `backend/.env`.

From `backend`, start the optional service and pull the same model tag you entered in `SCHEDULE_GENERATION_OLLAMA_MODEL`:

```bash
docker compose -f compose.dev.yaml --profile local-llm up -d ollama
docker compose -f compose.dev.yaml exec ollama ollama pull YOUR_MODEL_TAG
docker compose -f compose.dev.yaml up -d --build php-fpm workspace web
docker compose -f compose.dev.yaml logs --tail=50 queue-worker
```

Use `compose.prod.yaml` in production and recreate its `queue-worker` after changing settings. The Docker service has a persistent model volume, a private Docker endpoint, and one inference slot. The default Compose service is CPU-only. Set `OLLAMA_IMAGE` to a pinned image for a repeatable deployment and measure generation on your hardware. Start with a small section scope before trying a full term.

Ollama requests allow up to 90 seconds each. A run may make two attempts and has a 210-second job timeout. If your deployment overrides the queue's retry interval, keep it above the longest job timeout on that connection. For the bundled worker, this includes the 600-second export job, so the default retry interval is 660 seconds.
