# Security Policy

## Supported Version

Security fixes are applied to the current `main` branch. This portfolio release does not maintain older release branches.

## Report a Vulnerability

Report vulnerabilities through [GitHub private vulnerability reporting](https://github.com/vipertecpro/letterwardai.com/security/advisories/new). Do not open a public issue containing credentials, private customer content, payment data, signed URLs, or exploit details.

Include the affected route or component, reproduction steps, impact, and any suggested mitigation. Please allow a reasonable period for triage and remediation before public disclosure.

## Deployment Responsibilities

- Keep application, database, mail, OpenAI, Stripe, and storage credentials outside Git.
- Use separate credentials for local, staging, and production environments.
- Protect uploaded and generated assets according to their data classification.
- Validate Stripe webhook signatures and restrict Super Admin access.
- Rotate any credential that may have been exposed, even after Git history is rewritten.
