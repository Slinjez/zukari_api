<<<<<<< HEAD
# zukari_api
Diabetes tracker
=======
# Zukari API

The **Zukari API** is the Symfony backend for the Zukari diabetes companion app.

It handles authentication, user profiles, glucose logs, insulin logs, food logs, imports, dashboard summaries, and future integrations such as Google login and Android Health Connect activity sync.

---

## Features

- User registration.
- Email/mobile login.
- JWT authentication.
- Authenticated `/api/me` endpoint.
- Profile update endpoint.
- Google login endpoint foundation.
- Glucose log API.
- Insulin log API.
- Food log API.
- Bulk import/sync API.
- Dashboard summary API foundation.
- CORS configuration for local Vite development.
- Doctrine migrations for MySQL/MariaDB.

---

## Tech Stack

- PHP 8.3
- Symfony
- MySQL / MariaDB
- Doctrine ORM
- Doctrine Migrations
- LexikJWTAuthenticationBundle
- NelmioCorsBundle
- Google API Client

---

## Setup

```bash
composer install
```

Create `.env.local`:

```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/zukari_api?serverVersion=8.0.32&charset=utf8mb4"

JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=change_this_for_local_dev

GOOGLE_CLIENT_ID=
CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1):[0-9]+$'
```

Create database:

```bash
php bin/console doctrine:database:create
```

Run migrations:

```bash
php bin/console doctrine:migrations:migrate
```

Clear cache:

```bash
php bin/console cache:clear
```

---

## JWT Keys

Generate JWT keys:

```bash
php bin/console lexik:jwt:generate-keypair --overwrite
```

On WAMP/Windows, if OpenSSL config errors occur:

```powershell
$env:OPENSSL_CONF="C:\wamp64\bin\php\php8.3.14\extras\ssl\openssl.cnf"
php bin/console lexik:jwt:generate-keypair --overwrite
```

Confirm:

```text
config/jwt/private.pem
config/jwt/public.pem
```

Do not commit these key files.

---

## Run Local Server

```bash
symfony server:start
```

or:

```bash
php -S 127.0.0.1:8000 -t public
```

Default API base:

```text
https://127.0.0.1:8000/api
```

---

## API Endpoints

### Auth

```text
POST /api/auth/register
POST /api/auth/login
POST /api/auth/google
```

### Profile

```text
GET   /api/me
PATCH /api/me
```

### Glucose Logs

```text
GET    /api/glucose-logs
POST   /api/glucose-logs
PATCH  /api/glucose-logs/{id}
DELETE /api/glucose-logs/{id}
POST   /api/glucose-logs/import
```

### Insulin Logs

```text
GET    /api/insulin-logs
POST   /api/insulin-logs
PATCH  /api/insulin-logs/{id}
DELETE /api/insulin-logs/{id}
POST   /api/insulin-logs/import
```

### Food Logs

```text
GET    /api/food-logs
POST   /api/food-logs
PATCH  /api/food-logs/{id}
DELETE /api/food-logs/{id}
POST   /api/food-logs/import
```

### Sync

```text
POST /api/sync/import
```

### Dashboard

```text
GET /api/dashboard
```

---

## Example Register Request

```json
{
  "name": "Mwangi",
  "email": "mwangitest@example.com",
  "phone": "+254712577777",
  "password": "Kenya254$",
  "diabetesType": "type_1"
}
```

---

## Example Login Request

```json
{
  "identifier": "mwangitest@example.com",
  "password": "Kenya254$"
}
```

---

## Example Glucose Log

```json
{
  "clientUuid": "glucose-local-001",
  "value": 7.8,
  "unit": "mmol/L",
  "readingType": "fasting",
  "measuredAt": "2026-06-14T07:30:00+03:00",
  "notes": "Morning fasting reading"
}
```

---

## Database Tables

Current/foundation tables:

```text
users
glucose_logs
insulin_logs
food_logs
import_batches
doctrine_migration_versions
```

Suggested future tables:

```text
activity_daily_summaries
activity_sessions
reminders
notification_logs
user_preferences
refresh_tokens
audit_logs
```

---

## CORS Test

```powershell
curl.exe -k -i -X OPTIONS "https://127.0.0.1:8000/api/auth/register" `
  -H "Origin: http://localhost:5173" `
  -H "Access-Control-Request-Method: POST" `
  -H "Access-Control-Request-Headers: content-type,authorization"
```

Expected:

```text
Access-Control-Allow-Origin: http://localhost:5173
```

---

## Recommended Next API Work

1. Finalize health log migrations.
2. Add activity/steps API.
3. Add reminders API.
4. Add refresh tokens.
5. Add password reset.
6. Add email/phone verification.
7. Add dashboard insight calculations.
8. Add audit logging.
9. Add production deployment config.
>>>>>>> e507520 (Initial Zukari API setup)
