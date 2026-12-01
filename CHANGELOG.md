# Changelog

## 1.0.0

### Added

- `/llms.txt` with link lists of the menu categories, the newest products and the CMS pages of the store, and
  `/llms-full.txt` with their content as Markdown, cached until the catalog or the CMS pages change.
- Markdown versions of product, category and CMS pages at their URL with `.md`, linked from the HTML pages with
  `<link rel="alternate" type="text/markdown">` and with a canonical link to the HTML page.
- Rules in `robots.txt` per store view for AI crawlers of model training, AI search and user requests, and further
  lines.
- IndexNow: changed products, categories and CMS pages are sent every 10 minutes, with a generated key and its key
  file; the results are kept for 30 days.
- Translations into 24 locales.
