# HeadFord Sourcing

Website and back office for **headfordsourcing.com**: verified Indian factories for US ecommerce brands
(leather goods from Agra/Kanpur, home textiles from Jaipur). A division of HeadFord Interactive.

- Laravel 11, PHP 8.3, MySQL (live) / SQLite (tests). No build step: plain Blade, CSS and JavaScript.
- `vendor/` is committed on purpose, so the server needs no Composer run.
- Secrets live only in `.env` on the server. `.env` files are never committed.

## Checks
Every push runs **Website checks** (`.github/workflows/checks.yml`):
PHP syntax, all templates compile, 211 end-to-end tests (buyers, factories, admin, security, website editor,
team report) and the on-site SEO audit (titles, descriptions, canonicals, structured data, broken links, noindex rules).
The site goes live only from a green run.

Run them locally:
```
cp tests/e2e/env.ci .env && php artisan key:generate && touch database/database.sqlite
bash tests/e2e/reset.sh && php artisan serve --port=8123 &
python3 tests/e2e/e2e.py && bash tests/e2e/reset.sh && python3 tests/e2e/seo_audit.py
```

## Guides
- `SETUP-GUIDE.txt`: first install on Cloudways, daily admin work (Hinglish).
- `docs/CLOUD-PLAN.md`: going live from GitHub, updates, and the AI teams in the cloud.
