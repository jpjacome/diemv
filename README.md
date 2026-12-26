# DIEM V · Construcción

The landing page for DIEM V's «Construcción»: two EPs and a live show, told as a reality on social media.
The page is a 3D brick, and each side is a section: the world map where fans add their city, the music, and the artist.

By [Dr Pixel](https://drpixel.app).

## What's here

| Folder | What it is |
|---|---|
| `app/` | **The site**: Laravel 13, Filament 5 (admin), three.js, Vite, SQLite in development |
| `estatico/` | A static copy of the page, for hosting without a server (nothing is saved) |
| `exportar-estatico/` | The scripts that make the static copy |
| `hero/`, `world/`, `versiones/` | Earlier prototypes, kept for reference |
| `exploraciones/`, `assets/`, `brand/` | Design explorations, source images and brand files |

## Run it

Needs PHP 8.4, Composer and Node.

```bash
cd app
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan diemv:import-cities   # the city search
php artisan storage:link
npm run build
php artisan serve
```

The admin is at `/admin`. Tests: `php artisan test`.
