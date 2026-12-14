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

Set these variables in `.env` or the production environment dashboard:

```env
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
```

Use a private, group, or supergroup chat ID. Never commit the bot token or expose it in logs, views, JavaScript, or API responses.

### Database migration

```bash
php artisan migrate
```

This adds `telegram_notification_logs` for idempotency and delivery history.

### Commands

```bash
php artisan pharmacy:check-expiry
php artisan pharmacy:monthly-report
php artisan pharmacy:yearly-report
php artisan telegram:test-alert
php artisan telegram:health
php artisan telegram:retry-failed
```

The expiry command checks exact 30-, 15-, 7-, 3-, and 1-day intervals plus already-expired batches. Report commands cover the previous completed month or year. Re-running them is safe because notification idempotency keys are stored in the database.

`telegram:test-alert` sends one test message. `telegram:health` lists failed sends from the last 24 hours (`--hours=`) and sends one alert to the chat when it finds problems; it sends nothing when delivery is clean. `telegram:retry-failed` resends failed alerts, and alerts stuck in `sending` longer than the 5-minute claim lease, using the stored message text, up to three attempts per alert (`--max-attempts=`, `--limit=`, `--days=`).

### Scheduling

Laravel schedules expiry checks daily at 08:00 Phnom Penh time, monthly reports on the first day at 08:30, and yearly reports on January 1 at 09:00. Tasks use `withoutOverlapping()`.

On a persistent host, run Laravel's scheduler every minute:

```bash
* * * * * cd /path/to/OMCMIS && php artisan schedule:run >> /dev/null 2>&1
```

Vercel Hobby serverless deployments do not provide a persistent Laravel scheduler or continuously running workers. The commands remain safe to invoke manually or through an external runner (for example a VPS cron, GitHub Actions runner, or hosted cron service that has secure access to the application environment), but Vercel itself should not claim to execute this schedule until an external scheduler and its database credentials have been tested.

### Tests

```bash
php artisan test tests/Unit/TelegramBotServiceTest.php tests/Feature/TelegramNotificationTest.php
```
