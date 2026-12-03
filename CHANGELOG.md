# Changelog

## 1.2.0

### Added

- Infrangible > AI Visibility > IndexNow Queue: the entries of the IndexNow queue with page, status, answer of
  IndexNow and times, with the mass actions "Send Again" and "Delete" and its own permission.

### Changed

- Requires `infrangible/m2-backend-widget` and `magento/module-backend`.

## 1.1.0

### Added

- Additional Attributes (Markdown Pages): product attributes that the Markdown versions of products and
  `llms-full.txt` show in addition to the attributes shown on the product page, for example attributes that the theme
  shows in its own way.
- Categories show the content of their CMS block (display modes "Static block only" and "Static block and products")
  in their Markdown version and in `llms-full.txt`; in `llms.txt`, the text of the block is the summary of categories
  without meta description and description. Categories with "Static block only" list no products.
- The event `infrangible_aivisibility_product_description` asks other modules for the description of products without
  meta description, short description and description, for `llms.txt`, `llms-full.txt` and the Markdown versions
  (Infrangible Catalog SEO answers with its product meta description template).
- The VCL that Magento generates for Varnish keeps the canonical link (`Link` header) of the Markdown versions;
  Magento's VCL removes the `Link` header of all responses.

### Changed

- The products of `llms-full.txt` show the same content as their Markdown versions: price, availability, attributes,
  image and description.
- Requires `magento/module-page-cache`.

### Fixed

- The home page links to the base URL of the store in `llms.txt` and in the canonical link of its Markdown version,
  instead of its identifier (for example `/home`).
- The page for blocked cookies (`web/default/cms_no_cookies`, "Enable Cookies") is left out of `llms.txt` like the page
  for missing pages.
- `llms.txt` is cleaned from the cache when a CMS block is saved or deleted.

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
