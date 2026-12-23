# NewAgricoApp

A web app for monitoring farm fields with Sentinel-2 satellite data. Draw a plot on a map, view vegetation and moisture indices, and get recommendations.

## Features

- Draw and save farm plots on an interactive map
- View **NDVI** (vegetation), **EVI** (enhanced vegetation) and **NDII** (moisture)
- Compare a field between two dates
- Recommendations based on index values

![Field selection](screenshots/map.png)
![NDVI layer](screenshots/ndvi.png)
![Date comparison](screenshots/compare.png)

## Tech Stack

Laravel, Inertia, Vue.js, Tailwind CSS, Leaflet, MySQL, Python, Google Earth Engine

## What you need

- A Google Maps API key (Maps JavaScript API)
- A Google Cloud project with Earth Engine access
- Python with `earthengine-api`, to sign in to Earth Engine

Sign in once on your computer:

```bash
pip install earthengine-api
python -c "import ee; ee.Authenticate()"
```

## Run with Docker

Requires Git and Docker Desktop.

```bash
git clone https://github.com/VeNtADoOoR/NewAgricoApp
cd NewAgricoApp
cp .env.example .env
```

In `.env`, set `GOOGLE_MAPS_KEY`, `GEE_PROJECT` and `DOCKER_DB_PASSWORD` (any long random value). Then:

```bash
docker compose build
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Copy the printed key into `APP_KEY` in `.env`, then start the app:

```bash
docker compose up -d
```

Open http://localhost:8080. Database migrations run automatically.

## Run without Docker

Requires PHP 8.2+ (with `zip` and `pdo_mysql`), Composer, Node.js and MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

In `.env`, set `GOOGLE_MAPS_KEY`, `GEE_PROJECT` and your MySQL settings (`DB_CONNECTION=mysql` and the `DB_` lines). Then:

```bash
php artisan migrate
php artisan storage:link
```

Run these in two terminals:

```bash
php artisan serve
npm run dev
```

Open http://127.0.0.1:8000.

## Email verification

New accounts must verify their email. By default, the link is written to the log instead of being sent: `storage/logs/laravel.log`, or `docker compose logs app` with Docker. To receive emails in a test inbox, add your [Mailtrap](https://mailtrap.io) SMTP settings to `.env`.

After changing `.env` with Docker, run `docker compose up -d` again.
