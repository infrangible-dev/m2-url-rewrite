# Infrangible URL Rewrite

Extends the URL rewrites of Magento: redirects for old addresses with parameters, the time of the last use and an
automatic cleanup of redirects that nobody needs anymore.

## Features

### Old addresses with parameters

After changing the shop system, search engines and links still use addresses like `/index.php?cl=details&id=5`. Magento
ignores everything after the question mark when it searches for a rewrite. With this module, the request path of a
rewrite can contain it:

| Request Path                | Target Path            |
|-----------------------------|------------------------|
| `index.php?cl=details&id=5` | `red-shoes.html`       |
| `shop.php?cat=12`           | `shoes.html`           |
| `search?q=summer`           | `https://example.com/` |

- The parameters have to be the same, in the same order. They are not added to the new address.
- The recommended nginx configuration of Magento refuses other PHP files than its own, for example `shop.php`. To
  redirect them, the web server has to pass these addresses to Magento: `location = /shop.php { rewrite ^
  /index.php last; }`. `index.php` works without a change.
- Create the rewrites as usual under Marketing > SEO & Search > URL Rewrites.

### Last use

The list of the URL rewrites has the column "Redirect Last Used". The time is saved at most once per day and redirect.
Only redirects of the storefront are recorded, not requests of the GraphQL API. Browsers remember permanent redirects,
so further visits of the same person may not be counted.

### Cleanup

If enabled, the module deletes the redirects that nobody used for a set number of days, every night:

- Magento does not store when a redirect was created. The days therefore count from the first run of the cleanup that
  finds the redirect. Nothing is deleted before.
- Redirects that Magento creates when the URL key of a product or category changes are deleted, too. The rewrites of the
  current addresses are never deleted.
- Redirects that are the target of another redirect are kept.
- The log of the run contains the deleted redirects with their target.

## Configuration

Stores > Configuration > Infrangible Solutions > URL Rewrites, per store view.

| Setting                           | Default |
|-----------------------------------|---------|
| Cleanup > Delete Unused Redirects | No      |
| Cleanup > Days Without Use        | 365     |
| Cleanup > Redirects per Run       | 1000    |

## Running

The cron job `task_url_rewrite_cleanup` runs every night at 3:15 in the time zone of the default configuration. The time
can be changed under Stores > Configuration > Tasks > URL Rewrites.

```bash
bin/magento task:url_rewrite_cleanup --console --test
```

With `--test`, the redirects are only listed. `--store_code=<code>` limits a run to one store view.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-url-rewrite
bin/magento module:enable Infrangible_UrlRewrite
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible URL Rewrite is licensed under the MIT License - see the LICENSE file for details.
