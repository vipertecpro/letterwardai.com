# Letterward AI Backup Strategy

Letterward AI stores workspace membership, project briefs, generated posts, scene prompts, media metadata, usage, audit events, and billing records. Generated images and videos are application data; Stripe and OpenAI are not backups for local records.

## Back Up

- The production database.
- Private and public object-storage buckets used by the configured Laravel disks.
- Environment configuration held in the deployment platform's secret store.
- Logs retained for incident response.
- The exact deployed source revision and build artifacts.

Never place backups in the repository, a public web directory, or an unsigned public URL.

## Frequency and Retention

- Take database snapshots at least daily and more frequently for active production environments.
- Back up generated-media storage incrementally at least daily.
- Capture configuration after every credential or infrastructure change.
- Keep short-term daily restore points and longer monthly snapshots when business or legal requirements justify them.
- Apply retention rules to logs, audit records, billing records, and user-generated content separately.

## Restore Procedure

1. Record the incident, requested restore point, and responsible operator.
2. Put production into maintenance mode if data could change during the restore.
3. Restore the database and object storage into an isolated environment first.
4. Verify workspace isolation, authentication, project stages, generated media, subscriptions, invoices, and audit records.
5. Promote the restored data only after validation.
6. Rotate affected credentials and document the result when the restore follows a security incident.

Restrict backup access to trusted operators, encrypt backups at rest and in transit, and test recovery regularly.
