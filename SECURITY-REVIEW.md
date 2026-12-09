# OMCMIS Pharmacy Security and Production Blocker Review

Review date: 2026-12-09

This report records read-only diagnostics and security findings. No Production
environment values, database records, Telegram messages, or source-code changes
were made during the investigation.

## Security findings

| # | Severity | Location | Finding | Confidence |
|---|---|---|---|---|
| 1 | High | Local commit `6532d96`, `config/services.php:32` | A hardcoded value matches the Telegram Bot API token format and has no obvious placeholder indicators. Its validity was not checked, and its value is intentionally omitted. The commit is not present in the local `origin/*` refs checked during this audit. | High that it is token-shaped; validity unknown |
| 2 | High | Vercel project settings | A `vercel curl` diagnostic unexpectedly created an Automation Protection Bypass secret. Vercel reported one enabled bypass. The secret was not printed. Removal was authorized afterward but could not be completed: the Dashboard session was unauthenticated, and the CLI removal operation requires the secret value. | Confirmed |

The reviewed release source, `origin/feature/monthly-telegram-report`, references
`TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` through environment variables and
contains no token-shaped literal. Do not rewrite local Git history. If the
local value is an active bot token, rotate it only after the owner authorizes
rotation.

## Production Medicine Create failure

- The official Medicine Create URL returns HTTP 500.
- A fresh request returned HTTP 500 with request ID
  `26bmz-1796801218814-d94165a167f0`. Vercel runtime logs contained only the
  function-wrapper access line; the invocation record had no error code or
  exception stack trace.
- Production `APP_KEY` is present but is an 11-byte plain-text value. The
  application config selects `AES-256-CBC`, which requires a 32-byte key.
  Laravel's Encrypter throws `RuntimeException: Unsupported cipher or incorrect
  key length. Supported ciphers are: aes-128-cbc, aes-256-cbc, aes-128-gcm,
  aes-256-gcm.` for this mismatch.
- This is a confirmed configuration defect and a high-confidence explanation
  for the 500, but the exact exception emitted by the live request is not
  available in Vercel logs. The key must not be replaced without owner approval;
  first restore the correct existing Production key from an authorized secure
  source. Replacing it may invalidate encrypted sessions or data.
- The Hobby runtime-log query reported a 30-minute retention limit. A fresh
  request was queried within that window, but no Laravel exception or PHP
  stderr trace was available. The remaining evidence needed for an exact live
  exception is the Laravel exception log or PHP function stderr for the
  request ID above.

## Vercel project and deployment

- Correct project: `mocmis_pharmacy`
- Project ID: `prj_lgWFF7RvGXjIPEys7Rv1PTUUPzJs`
- GitHub: `kkon0775-ctrl/mocmis_pharmacy`
- Configured Production branch: `main`
- Official domain: `https://mocmispharmacy.vercel.app`
- The local `.vercel/project.json` points to a different project and was not
  changed.
- The official alias resolved to READY deployment
  `dpl_3XHbZrLcxfp3XVAKQtwP3xtiyVyu`, commit
  `145c9533686a16cdd6159b9d68e4a764b20dace0`, ref
  `feature/telegram-pharmacy-notifications`. Its `vercel.json` has no schedule
  configuration, despite the project's configured Production branch being
  `main`.

## Environment and database

- Missing from the Production environment-variable store: `APP_ENV`,
  `APP_DEBUG`, `APP_URL`. `APP_ENV` is supplied by the deployed configuration.
- `APP_KEY` and the required DB and Telegram variable names are present.
  Secret values are omitted. `APP_KEY` has the invalid format described above.
- A previous read-only connection attempt from this workstation failed with
  PDO `HY000` / driver code `2002`. This does not establish whether Vercel can
  reach MySQL. No database write or migration was performed.
- Telegram delivery was not tested; no Telegram message was sent.

## Monthly schedule

- Both the legacy Cron registry and the Vercel Schedules registry reported
  zero active schedules for Production.
- The live deployment commit has no schedule configuration, explaining the
  empty registry.
- The reviewed integration branch declares
  `monthly-pharmacy-report` for `0 8 1 * *`, timezone
  `Asia/Phnom_Penh`, targeting
  `/api/cron/monthly-pharmacy-report` with a 15-minute jitter window.
- Vercel's Schedules feature supports IANA timezones and is available on Hobby.
  Hobby schedules may run within the configured jitter window, so an 08:00
  target can execute as late as 08:15.
- No schedule was registered or deployed during this investigation.

## Git and validation

- Reviewed integration source: `origin/feature/monthly-telegram-report`.
- It is four commits ahead of `origin/main`, zero behind, with no merge-tree
  conflicts in the prior read-only comparison.
- Local `main` remains dirty with 27 pre-existing worktree entries and was not
  used as a release source. No reset, revert, push, merge, or deployment was
  performed.
- Existing verification from the latest audit: integration branch 30 tests /
  100 assertions passed; root worktree 16 tests / 68 assertions passed; PHP
  syntax, `npm run build`, and `git diff --check` passed. No source was changed
  in this investigation.

## Safe release sequence

1. Restore the existing valid Production `APP_KEY` from an authorized secure
   source; do not generate or rotate it without approval.
2. Obtain the Laravel/PHP exception trace for the fresh failing request and
   verify MySQL reachability from the Vercel runtime after the key is corrected.
3. Use `origin/feature/monthly-telegram-report` for the reviewed pull request
   into `main`; exclude dirty local `main`.
4. After explicit approval, deploy through the verified `mocmis_pharmacy`
   project and confirm the actual Production commit and the registered
   `monthly-pharmacy-report` schedule.
5. Revoke the diagnostic Automation Protection Bypass through the authenticated
   Vercel Dashboard. Do not share its secret in chat.
