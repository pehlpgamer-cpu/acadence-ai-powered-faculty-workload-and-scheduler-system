# Production web image: builds the React SPA and serves it, proxying /api to php-fpm.
# Build context is the repository root (see compose.prod.yaml), so frontend/ is reachable.

# Stage 1: build the SPA
FROM node:24-alpine AS frontend
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
# Same-origin API by default; override with --build-arg for a separate API host.
ARG VITE_API_URL=/api/v1
ENV VITE_API_URL=${VITE_API_URL}
RUN npm run build

# Stage 2: nginx
FROM nginx:1.29-alpine
COPY backend/docker/production/nginx/nginx.conf /etc/nginx/nginx.conf
COPY --from=frontend /app/dist /var/www/frontend
RUN mkdir -p /var/www/certbot /etc/nginx/certs
EXPOSE 80 443
CMD ["nginx", "-g", "daemon off;"]
