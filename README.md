# completin/catalog-rules

Catalog health rules shared by the CompletIn Catalog Checkup apps: the
WordPress/WooCommerce plugin and the SaaS apps for e-commerce platforms
(Nuvemshop first).

The package only reads products and reports findings; it never changes a
product. Each consumer maps its platform's products to the package's neutral
product model, runs the rules, and stores and labels the findings itself.

Pure PHP 8.1+, no framework or platform dependencies.

## Install

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/completIn-softwares/catalog-rules" }
    ],
    "require": {
        "completin/catalog-rules": "^0.1"
    }
}
```

## License

GPL-2.0-or-later.
