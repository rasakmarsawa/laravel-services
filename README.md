# Laravel Authentication Service

A stateless JWT authentication API with rotating refresh tokens, magic link password reset, and rate limiting. Includes an AdminLTE 4 frontend dashboard.

## Features

- **JWT Access Tokens** - 15 min TTL, HS256, UUID in `sub` claim, stored in httpOnly `access_token` cookie
- **Rotating Refresh Tokens** - 64-char opaque strings, 1hr TTL, stored in `refresh_tokens` table + httpOnly `refresh_token` cookie, rotated on each use
- **Magic Link Password Reset** - Token emailed via Mailtrap, 30 min expiry, format: `http://localhost:8001/reset-password.html?token={token}&email={email}`
- **Rate Limiting** - Auth endpoints: 10 req/min/IP, Password reset: 3 req/hour/IP
- **Queue Emails** - `SendEmailJob` processes emails asynchronously
- **Scheduled Cleanup** - Expired refresh tokens cleaned every 15 minutes via `CleanExpiredRefreshTokens`
- **AdminLTE 4 Frontend** - Dashboard with stats, charts, activity feed + Profile management

## Architecture

```
┌─────────────────────┐     ┌─────────────────────┐
│   Frontend (8001)   │     │   Backend (8000)    │
│  PHP built-in server│◄────│   Laravel API       │
│  (AdminLTE 4)       │ CORS │   (JWT + Cookies)   │
└─────────────────────┘     └─────────────────────┘
```

- Frontend: `frontend-services/` served on `http://localhost:8001`
- Backend: Laravel on `http://localhost:8000`
- CORS configured for `localhost:8001` with `supports_credentials: true`
- Trust proxies enabled (`$middleware->trustProxies(at: '*')`) for real IP detection

## API Endpoints

| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| POST | `/api/register` | Register new user | No |
| POST | `/api/login` | Login user | No |
| POST | `/api/refresh` | Refresh access token | Refresh token cookie |
| POST | `/api/logout` | Logout user | JWT |
| GET | `/api/me` | Get authenticated user | JWT |
| PUT | `/api/profile` | Update profile | JWT |
| GET | `/api/stats` | Dashboard statistics | JWT |
| POST | `/api/forgot-password` | Send magic link | No |
| POST | `/api/forgot-password/create` | Create reset email | No |
| GET | `/api/reset-password/verify` | Verify reset token | No |
| POST | `/api/reset-password` | Reset password | No |
| GET | `/api/hello` | Test endpoint | No |
| POST | `/api/test-email` | Test email queue | No |

## Frontend Pages

| Page | Path | Description |
|------|------|-------------|
| Login | `login.html` | Email/password authentication |
| Register | `register.html` | New user registration |
| Forgot Password | `forgot-password.html` | Request magic link |
| Reset Password | `reset-password.html` | Set new password via token |
| Dashboard | `home.html` | Stats cards, chart, activity feed, info boxes |
| Profile | `profile.html` | Update name, address, phone number |

## Frontend Structure

```
frontend-services/
├── index.html           # Landing page (unauthenticated)
├── login.html           # Login form
├── register.html        # Registration form
├── forgot-password.html # Request reset email
├── reset-password.html  # Reset password form
├── home.html            # Dashboard (requires auth)
├── profile.html         # Profile management (requires auth)
├── partials/
│   └── sidebar.html     # Shared sidebar (loaded via JS)
├── js/
│   └── api.js           # API client with auto token refresh
└── template/            # AdminLTE 4 assets
```

### API Client (`js/api.js`)

```javascript
// Public pages (no auto-refresh)
await simpleApiRequest('/me')

// Protected pages (auto-refresh on 401)
await apiRequest('/profile', { method: 'PUT', body: JSON.stringify(data) })
```

- `simpleApiRequest()` - no auto-refresh, used on auth pages to check session
- `apiRequest()` - auto-refreshes on 401 via `/api/refresh`, redirects to login on failure
- Both use `credentials: 'include'` for HttpOnly cookies

### Shared Sidebar

Loaded asynchronously via `loadSidebar(activePage)`:
- Fetches `partials/sidebar.html`
- Replaces placeholder with `<aside>` using `outerHTML`
- Sets active link via `data-page` attribute
- Re-initializes AdminLTE treeview and Layout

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

### Dashboard Stats
```bash
curl -X GET http://localhost:8000/api/stats \
  -b "access_token=your_access_token_here"
```
Returns: `{ total_users, api_calls_today, new_registrations_today, error_rate, queue_workers, avg_response_time }`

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
FRONTEND_URL=http://localhost:8001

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

## Running the Application

### Backend (Terminal 1)
```bash
cd C:\laragon\www\laravel-services
php artisan serve --host=0.0.0.0 --port=8000
```

### Frontend (Terminal 2)
```bash
cd C:\laragon\www\laravel-services
php -S localhost:8001 -t frontend-services
```

Access: `http://localhost:8001`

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
- CORS restricted to frontend origin with credentials