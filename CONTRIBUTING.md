# Contributing to Letterward AI

Thank you for improving Letterward AI. Keep changes focused, preserve workspace isolation, and never commit real credentials or customer data.

## Development Setup

```bash
git clone https://github.com/vipertecpro/letterwardai.com.git
cd letterwardai.com
composer setup
```

The default environment uses SQLite. Run the local application with:

```bash
composer dev
```

## Contribution Workflow

1. Open an issue for substantial behavior or architecture changes.
2. Create a focused branch from `main`.
3. Follow the existing Laravel, Inertia, React, TypeScript, and Tailwind conventions.
4. Add or update Pest tests for behavior changes.
5. Run `composer ci:check`.
6. Submit a pull request using the repository template.

Provider tests must fake OpenAI and Stripe requests. Never make real billable requests from automated tests.

By contributing, you agree that your contribution is licensed under the MIT License.
