# Laravel Authentication Service

A stateless JWT authentication API with rotating refresh tokens, magic link password reset, and rate limiting.

## Features

- **JWT Access Tokens** - 15 min TTL, HS256, UUID in `sub` claim, stored in httpOnly `access_token` cookie
- **Rotating Refresh Tokens** - 64-char opaque strings, 1hr TTL, stored in `refresh_tokens` table + httpOnly `refresh_token` cookie, rotated on each use
- **Magic Link Password Reset** - Token emailed via Mailtrap, 30 min expiry, format: `http://localhost:3000/reset-password?token={token}&email={email}`
- **Rate Limiting** - Auth endpoints: 10 req/min/IP, Password reset: 3 req/hour/IP
- **Queue Emails** - `SendEmailJob` processes emails asynchronously
- **Scheduled Cleanup** - Expired refresh tokens cleaned every 15 minutes via `CleanExpiredRefreshTokens`

## API Endpoints

| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| POST | `/api/register` | Register new user | No |
| POST | `/api/login` | Login user | No |
| POST | `/api/refresh` | Refresh access token | Refresh token cookie |
| POST | `/api/logout` | Logout user | JWT |
| GET | `/api/me` | Get authenticated user | JWT |
| PUT | `/api/profile` | Update profile | JWT |
| POST | `/api/forgot-password` | Send magic link | No |
| GET | `/api/reset-password/verify` | Verify reset token | No |
| POST | `/api/reset-password` | Reset password | No |

## Request/Response Examples

### Register
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"John Doe","email":"john@example.com","password":"password123","password_confirmation":"password123"}'
```
Returns: 201 with user data, sets `access_token` and `refresh_token` cookies

### Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","password":"password123"}'
```
Returns: 200 with user data, sets `access_token` and `refresh_token` cookies

### Refresh Token
```bash
curl -X POST http://localhost:8000/api/refresh \
  -b "refresh_token=your_refresh_token_here"
```
Returns: 200 with new tokens (old refresh token invalidated)

### Get Profile
```bash
curl -X GET http://localhost:8000/api/me \
  -b "access_token=your_access_token_here"
```

### Update Profile
```bash
curl -X PUT http://localhost:8000/api/profile \
  -H "Content-Type: application/json" \
  -b "access_token=your_access_token_here" \
  -d '{"name":"New Name","address":"123 Street","phone_number":"+1234567890"}'
```

### Forgot Password
```bash
curl -X POST http://localhost:8000/api/forgot-password \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com"}'
```
Returns: 200, sends magic link email

### Verify Reset Token
```bash
curl -X GET "http://localhost:8000/api/reset-password/verify?token=abc123&email=john@example.com"
```

### Reset Password
```bash
curl -X POST http://localhost:8000/api/reset-password \
  -H "Content-Type: application/json" \
  -d '{"token":"abc123","email":"john@example.com","password":"newpassword123","password_confirmation":"newpassword123"}'
```

### Logout
```bash
curl -X POST http://localhost:8000/api/logout \
  -b "access_token=your_access_token_here; refresh_token=your_refresh_token_here"
```

## Environment Variables

```env
APP_KEY=base64:...
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:3000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel-services
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME="Laravel App"

QUEUE_CONNECTION=database
```

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan queue:work
php artisan schedule:work
```

## Testing

```bash
php artisan test
```

## Database Migrations

- `users` - uuid, name, email, password, address, phone_number
- `refresh_tokens` - user_id, token, expires_at
- `password_reset_tokens` - email, token, created_at

## Scheduled Commands

- `CleanExpiredRefreshTokens` - runs every 15 minutes to remove expired refresh tokens

## Security

- All tokens stored in httpOnly, secure, SameSite=Lax cookies
- JWT secret from `APP_KEY`
- Passwords hashed with bcrypt
- Rate limiting on auth endpoints
- Refresh token rotation prevents replay attacks