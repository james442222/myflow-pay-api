# MyFlowPay API

Laravel 13 JSON API behind the MyFlowPay merchant dashboard and hosted checkout
pages. It owns merchants, payment links, payments, withdrawals and the Shwary
mobile-money integration.

## Requirements

- PHP 8.3+ (developed on 8.4)
- Composer 2
- SQLite locally, MySQL or PostgreSQL in production

## Getting started

```sh
composer setup          # install, .env, app key, sqlite database, migrate
php artisan db:seed     # optional demo merchant + admin (never runs in production)
php artisan serve
```

Set at least `FRONTEND_URL`, the `SHWARY_*` credentials and
`SHWARY_WEBHOOK_SECRET` in `.env`. Every variable is documented in
`.env.example`.

## Tests, lint and formatting

```sh
php artisan test
vendor/bin/pint --test
php artisan route:list
```

## Authentication

Merchants authenticate with Sanctum personal access tokens: `POST /api/login`
returns a bearer token, sent as `Authorization: Bearer <token>` afterwards. The
`admin` role lives on the merchant record and is enforced server side by the
`admin` middleware — never by the client.

## API surface

### Public

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/api/register` | Create a merchant account |
| POST | `/api/login` | Exchange credentials for a token |
| POST | `/api/forgot-password` | Email a reset link |
| POST | `/api/reset-password` | Consume a reset token |
| GET | `/api/email/verify/{client}/{hash}` | Signed email verification link |
| GET | `/api/payment-links/resolve/{slug}` | Checkout payload for a link |
| POST | `/api/payments` | Start a payment for a link |
| GET | `/api/payments/{payment}/status?reference=` | Poll a payment |
| PUT | `/api/payments/{payment}/customer-info` | Attach payer details |
| GET | `/api/payment-links/download/{slug}?reference=` | Digital product download |
| POST | `/api/webhooks/shwary` | Provider callback |

### Authenticated merchant (`auth:sanctum`)

`GET /api/user`, `POST /api/logout`, `POST /api/onboarding`,
`POST /api/email/resend`, `POST /api/update-password`,
`GET /api/connection-logs`, `PUT /api/profile`, `POST /api/profile/avatar`,
`POST /api/profile/regenerate-key`, `GET /api/payments`,
`GET /api/payments/stats`, `GET /api/payments/{payment}`,
`apiResource /api/payment-links`, `GET /api/payment-links/{link}/transactions`,
`GET /api/withdrawals`, `POST /api/withdrawals`, `GET /api/withdrawals/balance`.

### Admin (`auth:sanctum` + `admin`)

`GET /api/admin/overview`, `GET /api/admin/clients`,
`PATCH /api/admin/clients/{client}/status`, `GET /api/admin/transactions`,
`GET /api/admin/system/health`.

## Security model

- A payment's merchant and price come from the payment link, never from the
  request body, and fixed-price links reject any other amount.
- Payment outcomes are only ever written after re-fetching the transaction from
  Shwary and checking its amount; a webhook body is treated as a signal, not as
  truth, and callbacks must carry `SHWARY_WEBHOOK_SECRET`.
- Checkout endpoints that touch an existing payment require its reference.
- Digital products live on a private disk and are streamed only to a payer
  holding the reference of a confirmed payment for that link.
- Back-office endpoints may only change a merchant's account status.
- Balances are held per currency and withdrawals are checked inside a
  transaction against the available balance in that same currency.
