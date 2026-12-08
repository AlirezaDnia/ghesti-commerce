# Ghesti Commerce — قسطی کامرس

A free WordPress plugin that shows the per-installment price of WooCommerce products in a small, clean grey box — provider logo plus one line: *"Buy in X installments of Y"*. Supports Iranian BNPL providers and direct store installments.

[Davoodinia](https://davoodinia.ir) · WordPress.org: [ghesti-commerce](https://wordpress.org/plugins/ghesti-commerce/) (pending review)

## Features

- Iranian BNPL providers: SnappPay, DigiPay, TorobPay, AzkiVam, Tara — plus direct store installments using your own site logo
- Per-provider settings: enable/disable, installment count, fee %, minimum order amount
- Installment amount calculated from the product price: price × (1 + fee %) ÷ installments, with adjustable rounding and Persian digits
- Two templates: horizontal (logo beside the sentence) and square (logo on top, sentence below)
- Display position: under the title, under the price, under the short description, under the add-to-cart button, in the shop loop, or anywhere with the `[ghesti_commerce]` shortcode
- Small installment badge in product archives (shop, categories, search) with its own toggle
- Variable products: the installment amount updates live when options change
- Fully Persian RTL admin panel with three tabs: providers, display & template, general settings
- Display and calculation only — it does not connect to any payment gateway

## Installation

1. Download the latest release (or the plugin from WordPress.org).
2. In WordPress go to **Plugins → Add New → Upload Plugin** and upload the zip.
3. Activate it (WooCommerce must already be active), then go to **قسطی کامرس** in the dashboard to enable your providers.

## Requirements

- WordPress 5.8+
- PHP 7.4+
- WooCommerce 6.0+

## License

GPLv2 or later. See `LICENSE.txt`.
