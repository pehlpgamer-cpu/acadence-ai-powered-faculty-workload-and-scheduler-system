# Acadence frontend

Install dependencies with `npm ci` and run `npm run dev`. The Vite development server proxies `/api` to `http://localhost:90`, matching the backend quick start. Set `API_PROXY_TARGET` to change the proxy target, or set `VITE_API_URL` to the full API base URL (for example, `https://example.com/api/v1`). A separate API origin must permit the frontend origin and the Authorization header in its CORS configuration. Production deployments using the default relative URL must proxy `/api` to Laravel and route frontend paths to `index.html`.

The API issues Sanctum bearer tokens, which are stored in session storage for the current tab and revoked on sign out. Building access is controlled by backend permissions; registering does not grant building permissions. Password compromise checks and unique building names are enforced by the server.

Run `npm run build` to build and `npx playwright test e2e/buildings.spec.ts --project=chromium` for the mocked browser smoke tests. Install Playwright browsers first if needed (`npx playwright install chromium`).
