<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## OMCMIS Telegram Pharmacy Alerts

### Environment

Set these variable names in the local environment and the Vercel Production environment:

```env
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
CRON_SECRET=
```

Use a private chat ID. The `telegram:check-connection` command validates bot access and verifies that the target is a private chat without sending a message. Never commit credentials or expose them in logs, views, JavaScript, or API responses.

### Database migrations

The notification log, claim lease, and shared cron-lock tables are created by forward-only migrations. Review the migration ledger and schema before applying them; do not apply Production migrations without separate approval.

### Commands

```bash
php artisan telegram:check-connection
php artisan pharmacy:check-expiry
php artisan pharmacy:monthly-report
php artisan pharmacy:yearly-report
```

The expiry command checks exact 30-, 15-, 7-, 3-, and 1-day intervals plus already-expired batches. Report commands cover the previous completed month or year. Re-running them is safe because notification idempotency keys are stored in the database.

### Local Laragon testing

Automated tests use an in-memory SQLite database and mocked Telegram HTTP requests. They never send real messages or access Production:

```bash
php artisan test tests/Unit/TelegramBotServiceTest.php tests/Feature/TelegramNotificationTest.php
```

### Scheduling

Vercel Cron is the sole production trigger for Telegram alerts. It invokes the authenticated endpoints daily at 01:00 UTC (08:00 Asia/Phnom_Penh), monthly on day one at 01:00 UTC, and yearly on January 1 at 01:00 UTC. Each endpoint uses a database-backed expiring lock shared across serverless instances. Do not configure Laravel Scheduler to run these same Telegram commands. Configure the required environment variables and database connection in the correct Vercel project before enabling production scheduling.

### Tests

```bash
php artisan test
```
