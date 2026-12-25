# IOU Friends

A personal IOU tracker built with Laravel 13, Livewire 4, and Flux UI. Friends can connect, record money owed or lent, approve and settle IOUs, and receive automated due-date reminders.

## Features

- **Friends:** Search users by username, name, or exact email; send, accept, decline, cancel, or remove friendships.
- **IOU Workflow:** Borrowers create IOU requests with currency (`USD`, `EUR`, `GBP`, `CAD`, `AUD`, `JPY`) and due date; lenders approve or decline; borrowers mark paid; lenders confirm (closing to history) or dispute with a note.
- **Automated Reminders:** Daily scheduled command (`ious:send-reminders` at 09:00) sends approaching (3 days before), due-today, and overdue notifications by email and in-app.
- **Authentication & Security:** Email/password, Google OAuth (Socialite), email verification, two-factor authentication (TOTP), and passkeys (WebAuthn).

## Requirements

- PHP 8.3+
- Composer
- Node.js 22+ and npm

## Local Setup

```bash
git clone git@github.com:dkaneshi/iou-app.git
cd iou-app
composer setup
```

To populate sample friends and IOUs:

```bash
php artisan db:seed
```

Start the local dev server:

```bash
composer dev
```

### Seeded Accounts

All seeded users are verified and use the password `password`:

- **Group 1 (mutual friends):** `alex@example.com` (`@alex`), `ben@example.com` (`@ben`), `chloe@example.com` (`@chloe`)
- **Group 2 (mutual friends):** `dana@example.com` (`@dana`), `eli@example.com` (`@eli`), `fiona@example.com` (`@fiona`), `gabe@example.com` (`@gabe`)

### Optional: Google OAuth

Set these variables in `.env` to enable Google sign-in:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

### Automated Reminders

Run reminders manually or via Laravel's scheduler (`php artisan schedule:work` / cron):

```bash
php artisan ious:send-reminders
```

## Checks & Tests

```bash
composer ci:check      # Clear config, Pint, PHPStan (level 7), and Pest test suite
composer lint:check    # Laravel Pint
composer types:check   # PHPStan / Larastan
php artisan test       # Pest tests
```
