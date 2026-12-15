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

## Using the rules

```php
$rules = new RuleSet(fn () => array_merge(
    RuleSet::defaults(new Units('kg', 'cm'), timeZone: $storeTimeZone),
    RuleSet::content(), // description, SEO and brand: opt-in
));
$findings = (new RuleEngine($rules, fn () => $disabledCodes))->inspect($product);
$score = (new Scorer($rules))->result(array_map(fn ($f) => $f->type, $findings));
```

Notes for consumers:

- **Building products.** Variants carry effective values (a WooCommerce
  variation's inherited weight, dimensions and NCM). Product-level `sku`,
  `gtin` and `stock` are only for a WooCommerce variable parent (or a grouped
  product's GTIN): for a product whose only variant carries them, leave them
  null, or the rule reports twice. `stock` is null when stock is not managed
  at that level. `Variant::$price` is the active price as stored, not one
  recomputed from sale dates. `ships` drives the logistics and NCM rules.
- **Null fields.** `null` means the platform has no such field, and the rule
  skips it. A consumer that resolves stored findings not seen in a run must
  disable a rule that cannot run (no NCM source, no GTIN field) instead of
  passing null, or every open finding of that type gets resolved.
- **Scoring unit.** `Scorer` scores whatever list of finding types it gets.
  Group findings by product (Nuvemshop) or by `variantId ?? productId` (one
  row per WooCommerce product or variation).
- **Partial reads.** A consumer that reads a variation without its family
  builds a Product with the parent's fields and that one variant, then drops
  the findings whose `variantId` is null.

## License

GPL-2.0-or-later.
