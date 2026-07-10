# Letterward AI Production Deployment Checklist

Use this checklist for a production environment with PHP 8.4, Node.js 22, MySQL or PostgreSQL, HTTPS, persistent object storage, a queue worker, and the Laravel scheduler.

## Environment

- Set `APP_ENV=production`, `APP_DEBUG=false`, and a final HTTPS `APP_URL`.
- Generate and preserve one stable `APP_KEY` in the platform secret store.
- Configure database, shared cache, sessions, queues, mail, and storage for the environment. Install `league/flysystem-aws-s3-v3` before selecting an S3-compatible disk.
- Keep Stripe test and live credentials in separate environments.
- Store the OpenAI API key through Super Admin settings; it is encrypted with `APP_KEY`.
- Ensure generated-media URLs are durable. OpenAI video references must be publicly reachable over HTTPS.

## Build and Deploy

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
```

Create the first platform administrator interactively after deployment:

```bash
php artisan letterward:create-super-admin
```

Never put administrator credentials or database seed commands in an automated deployment step.

## Queues and Scheduler

Post, image, regeneration, and video jobs run asynchronously. Configure a supervised queue worker with a visibility or retry window longer than the longest job timeout.

```bash
php artisan queue:work --queue=default --tries=1 --timeout=900 --max-time=3600
```

Run `php artisan schedule:run` every minute. The registered schedule maintains billing state, sends trial reminders, prunes queue batches, and runs model pruning.

## Stripe

- Configure `STRIPE_PUBLISHABLE_KEY`, `STRIPE_SECRET_KEY`, and `STRIPE_WEBHOOK_SECRET`.
- Point the webhook to `https://your-domain.example/stripe/webhook`.
- Subscribe only to the checkout, subscription, and invoice events handled by the application.
- Verify invalid signatures, duplicate delivery, checkout completion, payment success/failure, and retry behavior.
- Treat signed webhook processing—not the browser success redirect—as the source of truth.

## Release Verification

```bash
composer ci:check
php artisan route:list --except-vendor
php artisan schedule:list
php artisan migrate:status
```

- Verify registration, login, logout, password reset, email verification, two-factor authentication, and passkeys where configured.
- Verify workspace isolation with users from two separate workspaces.
- Exercise project creation, post generation, scene generation, image selection/regeneration, video generation, and downloads.
- Verify archive, restore, and permanent deletion.
- Confirm provider failures remain explicit and do not create fake successful output.
- Verify billing checkout, portal access, webhooks, country pricing, and usage limits.
- Verify Super Admin routes reject normal company users.
- Check `/up`, `/health`, application logs, failed jobs, queue latency, and scheduler execution.
- Confirm generated media remains available after redeployment.
- Re-run the secret scan and dependency audits before release.
