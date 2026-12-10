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

Use a private chat ID. Never commit the bot token or expose it in logs, views, JavaScript, or API responses.

### Database migration

```bash
php artisan migrate
```

This adds `telegram_notification_logs` and the claim-lease columns used for idempotency and delivery history. Run this only in a local/test environment unless Production backup recovery has been verified and the Production migration has been explicitly approved.

### Commands

```bash
php artisan pharmacy:check-expiry
php artisan pharmacy:monthly-report
php artisan pharmacy:yearly-report
```

The expiry command checks exact 30-, 15-, 7-, 3-, and 1-day intervals plus already-expired batches. Report commands cover the previous completed month or year. Recorded successful notifications are deduplicated by database idempotency keys; a network timeout after Telegram accepts a message can still result in a duplicate on retry.

### Scheduling

Laravel schedules expiry checks daily at 08:00 Phnom Penh time, monthly reports on the first day at 08:30, and yearly reports on January 1 at 09:00.

The scheduler uses the shared `database` cache store for its mutexes and each pharmacy task uses `onOneServer()` plus `withoutOverlapping()`. These scheduler locks require the shared `cache_locks` table. Laravel's cache-table migration creates both `cache_locks` and `cache`; the `cache` table is needed only if ordinary cache values use the database store. Vercel's application cache can remain `array`; scheduler locks explicitly use the database store.

For the current serverless deployment, use exactly one trusted external scheduler runner with secure access to the application release and its existing Production environment. Run Laravel's scheduler every minute:

```bash
* * * * * cd /path/to/OMCMIS-integration && php artisan schedule:run >> /var/log/omcmis-scheduler.log 2>&1
```

Do not run a second scheduler or also configure Vercel Cron. Vercel's current Hobby Cron limit is once per day with up to 59 minutes of timing variance, which is not sufficient for Laravel's every-minute scheduler. A Vercel Cron invoking an authenticated scheduler endpoint is an alternative only if the project plan supports per-minute jobs; no endpoint or Cron job is configured by this change. Use a single managed persistent runner rather than duplicating Production secrets in multiple services.

Before enabling the runner, confirm that the Production database has both cache tables and that the runner uses the same shared database/cache lock backend. Do not run `schedule:run` from an operator workstation against Production.

Configure the external runner to retain scheduler output in a private log and emit a health heartbeat for each invocation; alert on a failed invocation or a missed heartbeat. Do not discard all output with `/dev/null`. Also monitor Laravel application logs for individual scheduled command failures: a failed event is not automatically retried by a durable queue, and the next scheduled run may be the following day. Review stale `pending` notification claims (older than the two-minute lease) during incident handling; do not blindly rerun a command after an ambiguous Telegram timeout.

Notification claims expire after two minutes if a process is abandoned. Telegram does not accept an idempotency key for `sendMessage`, so a network timeout after Telegram accepts a message can still result in a duplicate when the failed notification is retried.

### Telegram configuration and security

Set `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` only in the Production secret manager. The `.env.example` entries are intentionally blank; never paste secret values into source, logs, or support messages. The token is part of Telegram's required API URL path, so do not enable HTTP request/URL tracing unless that path is redacted.

The configured chat must be the intended private group or chat. Have an authorized Telegram administrator confirm the bot is a member and has permission to send messages, then privately compare the configured chat ID with the intended chat. Do not publish the token or chat ID.

To check runtime configuration without printing values, run in a trusted environment:

```bash
php artisan tinker --execute="dump(['config_cached' => app()->configurationIsCached(), 'telegram_token_configured' => filled(config('services.telegram.bot_token')), 'telegram_chat_configured' => filled(config('services.telegram.chat_id'))]);"
```

This prints only cache/configuration booleans. It does not validate the token with Telegram or send a message.

### Tests

```bash
php artisan test tests/Unit/TelegramBotServiceTest.php tests/Feature/TelegramNotificationTest.php
```
