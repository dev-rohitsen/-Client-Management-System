# Client Management System

PHP Client Management System configured for **Cloudflare D1** (SQLite-compatible serverless database) and **Render** (Docker deployment).

## Database Setup (Cloudflare D1)

- **Database Name:** `clientmanagementsystem`
- **Schema & Seed File:** `Client-Management-System/Client-Management-System/Client Management System/SQL File/clientmsdb_d1.sql`
- **PHP Adapter:** `Client-Management-System/Client-Management-System/Client Management System/clientms/includes/d1_pdo.php`

### Default Demo Accounts (from seed SQL)
- **Admin Login (`/admin/`):** username `admin`, password `admin`
- **Client Login (`/client/`):** email `BatangPogi@gmail.com`, password `admin`

## Environment Variables

Copy `.env.example` to `.env` for local usage, or configure these environment variables in Render:

- `CLOUDFLARE_ACCOUNT_ID`
- `CLOUDFLARE_D1_DATABASE_ID`
- `CLOUDFLARE_API_TOKEN`

## Deploy on Render

This repository includes `render.yaml`, `Dockerfile`, and `docker-entrypoint.sh`.

1. Push this repository to GitHub.
2. In Render, click **New +** -> **Blueprint** (or **Web Service** using Docker) and connect the GitHub repository.
3. Set the secret environment variable `CLOUDFLARE_API_TOKEN` in Render.
4. Render will build the Docker image and expose `/health.php` for health checks.
