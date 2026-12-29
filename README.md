# Shared Product Specs

## Live demo

- [Ukrainian shop](https://unique-basement-raspberry.wpcomstaging.com/?share=23b4753d08198e681c09077e7496447ab670ea70afce6226466b0a4ec6c76bca)
- [American shop](https://enchanting-sweets-bird.wpcomstaging.com/?share=53c04ff6ee4f3399cc83b34e07147bdc44806d7be97b9b9e5129c66b05443462)
- Grill with the tablet option: [Ukrainian shop](https://unique-basement-raspberry.wpcomstaging.com/product/hazovyi-hryl-pryklad-100/?share=23b4753d08198e681c09077e7496447ab670ea70afce6226466b0a4ec6c76bca), [American shop](https://enchanting-sweets-bird.wpcomstaging.com/product/example-100-gas-grill/?share=53c04ff6ee4f3399cc83b34e07147bdc44806d7be97b9b9e5129c66b05443462)

These are temporary previews published with WordPress Studio, so the addresses look unusual. Open each shop with its link above: the `share` key unlocks the catalog, product and cart pages.

On a production site I would update the catalog with cron or a separate process that checks whether the file has changed and downloads it only then.

## About

A demo WooCommerce plugin and two small shops that use it. A Ukrainian and an American shop take product specs from one JSON catalog. Prices, names, sales and translations belong to each shop.

Example, the `GRILL-100` gas grill:

| | shop-ua | shop-us |
|---|---|---|
| Language | Ukrainian | English |
| Price | 54 990,00 ₴ | $1,299.00 |
| Number of grates | 3 | 3 |
| Volume | 60 л | 2.1 cu ft |
| Power | 12 кВт | 40,900 BTU/h |
| Maximum temperature | 300 °C | 572 °F |

If you change the number of grates in `catalog/products.json`, it is updated on both sites, while prices and translations stay the same. Locally the change is visible at once; with a catalog loaded from a URL it takes about 10 minutes after a push.

Each shop has 21 products: 5 grills, 6 parts and 10 accessories. All products are fictional.

## How it works

1. The plugin takes the product SKU and looks it up in the JSON file. The product ID is not suitable, because it may differ between sites.
2. The path to the JSON file is set by the `SHARED_SPECS_CATALOG_PATH` constant in `wp-config.php`.
3. The block is printed on the `woocommerce_single_product_summary` hook with priority 25: between the short description and the cart button.
4. Numbers in the JSON file are metric only. If the dimensions unit in the WooCommerce settings is `in`, the plugin converts them to US units.
5. Specs are cached with the Transients API. The cache is refreshed when the modification time or the size of the file changes.
6. If the file is missing, the JSON is broken or the SKU is unknown, the page works without the block. The reason is written to the WooCommerce log, source `shared-product-specs`.
7. A product may have only some of the specs or none at all: a charcoal grill has no power, and a cover is listed in the catalog as `{}`. The block then shows the rows it has or is not printed, and this is not an error. It is an error when the SKU is not in the catalog at all.

### Catalog from a URL

Shops on different servers cannot read the same file on a disk, but they can download it from the same address, for example from GitHub:

```bash
studio wp --path <site> config set SHARED_SPECS_CATALOG_URL https://raw.githubusercontent.com/romansh/woo/main/catalog/products.json --type=constant
```

- If this constant is set, the plugin uses the URL instead of `SHARED_SPECS_CATALOG_PATH`.
- Every 5 minutes the plugin downloads the file to `wp-content/uploads` and then reads this copy like a regular file.
- If the server is down or the answer is not JSON, the last good copy stays in place and the reason is written to the log.
- The file must be available without signing in, so the repository has to be public.

### Publishing with WordPress Studio

```bash
studio auth login
studio preview create --path <site>          # the link works for 30 days
studio preview update <host> --path <site>   # updates the site and extends the period
```

- A WordPress.com preview takes neither `wp-config.php` nor mu-plugins from the local site. That is why a separate plugin, `shared-specs-online`, sets the catalog address for it. It changes nothing on the local site.
- Open the preview with the full link, including `?share=...`. Without the key only the homepage is available; the catalog, products and cart show a "coming soon" page.
- `setup.sh` adds a `.deployignore` file, so that logs with local paths are not published.

### The "tablet instead of buttons" option

- The shared catalog tells whether the model exists with a tablet: the `"tablet": true` field in `catalog/products.json`. It is a property of the product, so it is the same for both shops.
- Each shop sets the extra price in the `shared_specs_tablet_price` product meta: 6 000 ₴ and $150. The option appears when there is both a flag in the catalog and a price in the shop.
- If the flag is removed or the catalog is not available, the option is not offered, and a request that asks for it adds a regular grill.
- The browser only sends the fact of the choice. The server calculates the price on the `woocommerce_before_calculate_totals` hook.
- JavaScript only updates the "Total" line on the product page: the price with the option × quantity. The main price at the top does not change.
- When the tablet is selected, the gallery shows the second photo, otherwise the first one. The photo in the cart also matches the choice.
- The choice is shown in the cart and saved in the order.

### Shop data

- `scripts/shop-ua.json` and `scripts/shop-us.json` describe one shop each: categories, product names and descriptions, prices, sales, arrival dates.
- `scripts/fill-shop.php` creates or updates all of this through the WordPress and WooCommerce APIs. It finds a product by SKU and a category by slug.
- The shops share only SKUs, specs and the `tablet` flag in `catalog/products.json`. There are no prices or names in it.

### Theme and homepage

- `theme/demo-shop` is a child theme of Storefront. The product page hooks the plugin relies on stay standard.
- Colors are set with the `storefront_setting_default_values` filter: Storefront itself builds the CSS for buttons, links, header and footer from them. Product cards, the banner and spacing are described in `style.css`.
- The homepage uses the Storefront "Homepage" template and the `homepage` hook: banner, categories, new arrivals, sales, featured products. Unneeded Storefront sections are removed with `remove_action`.
- Theme texts are translated into Ukrainian in `languages/uk.po`.

## Structure

```
catalog/products.json                 shared catalog of specs
images/                               fictional product illustrations (SVG and PNG)
plugin/shared-product-specs/
  shared-product-specs.php            includes and hooks
  includes/class-shared-specs-catalog.php   reads and checks the JSON file
  includes/remote.php                 downloads the catalog from a URL
  includes/cache.php                  cache and error log
  includes/units.php                  unit conversion
  includes/display.php                prints the block
  includes/tablet-option.php          "tablet instead of buttons" option
  assets/tablet-option.js             updates the "Total" line and the photo
  assets/product.css                  product page styles
  languages/                          uk translation
plugin/shared-specs-online/           catalog address for published copies
theme/demo-shop/
  functions.php                       colors, homepage, footer
  style.css                           look of the shop
  assets/                             logo and banner picture
  languages/                          uk translation
scripts/setup.sh                      creates and configures both sites
scripts/shop-ua.json, shop-us.json    shop data: categories and products
scripts/fill-shop.php                 fills a shop from its data file
scripts/check.sh                      checks the main scenario
scripts/check-cart.sh                 checks the tablet option: cart, order, catalog
scripts/check-url.sh                  checks the catalog from a URL
scripts/check-order.php               test order for check-cart.sh
tests/                                PHPUnit
```

## Setup

You need Linux, WordPress Studio CLI, Node.js 22+, PHP 8.4.1+ (for PHPUnit), Composer, `jq` and `curl`. The sites themselves run on PHP 8.3.

```bash
export SITES_DIR=/path/to/sites   # default: /home/roman/php/run/studio
scripts/setup.sh
```

The script creates `shop-ua` and `shop-us`, installs WooCommerce and Storefront, links the plugins and the theme with symlinks and fills the shops. It is safe to run again: sites are not recreated, products are not duplicated, and settings and demo data return to the values from the repository. The script prints the site addresses at the end.

## Checks

```bash
composer install
composer test         # PHPUnit
composer lint         # WordPress Coding Standards
scripts/check.sh      # main scenario on both sites
scripts/check-cart.sh # tablet option: cart, order, catalog
scripts/check-url.sh  # catalog from a URL: update, server failure, broken JSON
```

`check.sh` remembers the price, the label and the number of grates, changes the number in the JSON file and compares the pages. The original JSON is restored even after an error or Ctrl+C.

`check-cart.sh` first checks the price and the photo in the cart and the choice in the order, then switches the option off in the JSON file and checks that both shops stopped offering it. The JSON is restored in the same way.

## What has been verified

December 29, 2026, WordPress 7.2, WooCommerce 11.4.2, Storefront 4.6.2, WordPress Studio CLI 2.7.1:

- `setup.sh`: creating both sites from scratch and running it again on existing sites;
- `check.sh` on both sites;
- 19 PHPUnit tests for the catalog and unit conversion;
- plugin and theme code against the `WordPress` standard, no remarks;
- a missing file, broken JSON, an unknown SKU, a value that is not a number and a `tablet` flag that is not `true` or `false`: the page opens without the block and the option, the reason is in the log; a product without specs does not get into the log;
- `check-cart.sh` on both sites: price with and without the tablet, a forged price from the browser, the photo in the cart, the choice in the order, switching the option off in the catalog;
- both shops as WordPress.com previews with the catalog from GitHub: specs, the tablet option, price and photo in the cart. After the number of grates was changed on GitHub, both previews showed it within 5 minutes, while prices and labels stayed the same;
- `check-url.sh` on both sites with a local web server instead of GitHub; the script does fail if a broken answer replaces the good copy;
- the "Total" line in Chrome (on WooCommerce 11.4.1), including several items, and photo switching;
- the homepage, catalog, category and product pages were viewed in Chrome (also on 11.4.1) at 1100 and 390 px; no errors in the console;
- the width of the cart and checkout was measured in Chrome at 1920, 1568, 1100 and 390 px;
- `check.sh` does fail if the cache reset is broken, the block is removed, or the price or the label is tied to the catalog;
- `check-cart.sh` does fail if the plugin ignores the `tablet` flag in the catalog, does not save the choice in the order or does not change the photo in the cart.

## Limitations

- This is a demo on local sites with SQLite and on WordPress.com previews. The plugin has not been tested on a production server.
- Only a simple product and the classic Storefront theme have been tested. The block may not appear in block themes.
- The cache does not notice a change if the file size is the same and the modification time matches to the second.
- An error is logged on every page view, so the log grows quickly on a busy site. A product with a tablet price gets two entries, because both the specs block and the option read the catalog.
- A catalog from a URL is not updated at once: the plugin waits up to 5 minutes, and GitHub may cache the file for a few minutes more. The download happens during a page view, so once in 5 minutes one visitor may wait up to 5 seconds.
- With such a small catalog the cache gives almost no gain; it shows the approach.
- The theme has been viewed only in Chrome. There are no automated tests for the theme and for filling the shops.
- `fill-shop.php` does not delete products that are missing from the data file, and it rebuilds the menu every time.
- The test order is created through the WooCommerce API and deleted right away. Payment methods are not configured, so an order cannot be placed through the form on the site.
- The extra price can be changed only with `setup.sh` or WP-CLI; there is no field for it in the admin area.
- The flag in the catalog affects only new additions to the cart. A tablet that is already in the cart stays there with its extra price, even if the flag is removed or the catalog breaks.
- If a shop removes the extra price while a tablet is in the cart, the "Tablet" line stays, but the price becomes regular.
- Photo switching depends on the gallery order: the first photo is with buttons, the second one is with the tablet.
- "Order again" does not carry over the tablet choice.
- Printing the block and the cache are covered by `check.sh`; there are no separate unit tests for them.

## Use of AI

The code, theme, tests, scripts, illustrations and this README were written with AI (Claude) from my technical specification.
