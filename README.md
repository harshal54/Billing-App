# Project Setup

## Requirements

- PHP 8.2+ (extensions: `gd`, `exif`, `zip`, `mbstring`, `pdo_mysql`, `curl`)
- Composer
- MySQL
- Node.js + npm (only for building frontend assets)

## Installation

```bash
git clone <repository-url>
cd <project-folder>

composer install
cp .env.example .env
php artisan key:generate
```

## Configure `.env`

Fill in these values:

| Key | Purpose |
|---|---|
| `APP_URL` | Base URL of the app |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PREFIX` | Database connection |
| `QUEUE_CONNECTION=database` | Queue driver |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP for emails |
| `GEMINI_KEY` | Google Gemini API key |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` | S3 storage |
| `PDF_DISK` (`pdf_s3` or `pdf_local`), `PDF_S3_ROOT` | Where generated PDFs are stored |

Never commit `.env`.

## Database

```bash
php artisan migrate
```

## Storage

```bash
php artisan storage:link
```

## Frontend assets (optional)

```bash
npm install
npm run build
```

## Run locally

```bash
php artisan serve
php artisan queue:work
```

## Deploy (server)

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan queue:restart
```

Add a cron entry for the scheduler:

```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```
