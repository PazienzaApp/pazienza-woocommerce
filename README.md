# Pazienza for WooCommerce

Connect WooCommerce to [Pazienza](https://www.pazienza.app): automatically sync customers and orders, generate electronic invoices, and add Italian fiscal fields to checkout.

**WordPress.org:** [pazienza-for-woocommerce](https://wordpress.org/plugins/pazienza-for-woocommerce/) &nbsp;|&nbsp; **License:** GPL-2.0+

---

## Features

- **Customer sync** — WooCommerce customers are automatically created in Pazienza when an order is completed. If the customer already exists (matched by tax code or email), their data is updated.
- **Electronic invoicing** — Generate XML invoices (Italian SDI format) directly from any WooCommerce order. Pazienza handles submission to the Sistema di Interscambio.
- **Fiscal fields at checkout** — Adds required Italian billing fields: tax code (codice fiscale), VAT number (partita IVA), SDI recipient code, and PEC email. Fields are shown based on customer type (individual or business).
- **Block Checkout compatible** — Works with both classic WooCommerce checkout and the new WooCommerce Block Checkout.
- **VAT exemption codes (Natura IVA)** — Configure the VAT nature code (N1–N7) per product or category.
- **VAT rate mapping** — Map WooCommerce tax rates to Pazienza rates for consistent invoicing.
- **My Account integration** — Logged-in customers can view their invoices in the "My Account" area.

## Requirements

- WordPress 6.4 or later, PHP 8.1 or later
- WooCommerce 8.0 or later
- Active [Pazienza](https://www.pazienza.app) account

## Installation

1. Install **Pazienza for WooCommerce** via **Plugins › Add New**, or upload the folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to **WooCommerce › Settings › Pazienza** and click **Connetti a Pazienza** to authorise the site via OAuth.
4. Fill in your company details in the **Company** tab (business name, VAT number, SDI/PEC).
5. Configure VAT rates in the **VAT Rates** tab and checkout fields in the **Checkout** tab.

## Development

The Block Checkout component is built with `@wordpress/scripts`. To rebuild the compiled assets:

```bash
cd block-checkout
npm install
npm run build
```

Source files are in `block-checkout/src/`. Compiled output lands in `block-checkout/build/` and is committed to the repository so the plugin works without a build step on production.

## External Service

This plugin communicates with the Pazienza Cloud API to sync customers, create invoices, and retrieve configuration data. An active Pazienza account is required.

- [Terms of Service](https://www.pazienza.app/termini)
- [Privacy Policy](https://www.pazienza.app/privacy)

Data transmitted includes: customer personal and fiscal data (name, address, tax code, VAT number, SDI/PEC), and order data (products, amounts, VAT). No data is shared with third parties.

## License

[GPL-2.0+](license.txt)
