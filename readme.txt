=== Pazienza for WooCommerce ===
Contributors: pazienza
Tags: woocommerce, invoicing, electronic invoice, customers, sync
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 8.0
WC tested up to: 9.x

Connect WooCommerce to Pazienza: automatically sync customers and orders, generate electronic invoices, and add Italian fiscal fields to checkout.

== Description ==

**Pazienza for WooCommerce** connects your WooCommerce store to [Pazienza](https://www.pazienza.app) — the management platform for Italian professionals and small businesses.

GitHub: [https://github.com/PazienzaApp/pazienza-woocommerce](https://github.com/PazienzaApp/pazienza-woocommerce)

Every completed order is synced automatically: the customer is created or updated in Pazienza, and from the order screen you can generate an electronic invoice (XML SDI format) with a single click.

= Key Features =

* **Customer sync** — WooCommerce customers are automatically created in Pazienza when an order is completed. If the customer already exists (matched by tax code or email), their data is updated.
* **Electronic invoicing** — Generate XML invoices (Italian SDI format) directly from any WooCommerce order. Pazienza handles submission to the Sistema di Interscambio.
* **Fiscal fields at checkout** — Adds required Italian billing fields to checkout: tax code (codice fiscale), VAT number (partita IVA), SDI recipient code, and PEC email. Fields are shown intelligently based on customer type (individual or business).
* **Block Checkout compatible** — Works with both classic WooCommerce checkout and the new WooCommerce Block Checkout.
* **VAT exemption codes (Natura IVA)** — Configure the VAT nature code (N1–N7) per product or category, required for invoices under VAT exemption regimes.
* **VAT rate mapping** — Map WooCommerce tax rates to Pazienza rates for consistent invoicing.
* **My Account integration** — Logged-in customers can view their invoices in the "My Account" area.
* **Order panel** — Each order screen shows the Pazienza sync status and a button to create or view the invoice.

= Requirements =

* Active Pazienza account ([plans & pricing](https://www.pazienza.app/prezzi))
* **Pazienza Core** plugin active
* WooCommerce 8.0 or later
* WordPress 6.4 or later, PHP 8.1 or later

= External Service =

This plugin communicates with the Pazienza Cloud API ([https://www.pazienza.app](https://www.pazienza.app)) to sync customers, create invoices, and retrieve configuration data. An active Pazienza account is required.

* [Terms of Service](https://www.pazienza.app/termini)
* [Privacy Policy](https://www.pazienza.app/privacy)

Data transmitted includes: customer personal and fiscal data (name, address, tax code, VAT number, SDI/PEC), and order data (products, amounts, VAT). No data is shared with third parties.

== Source Code ==

The human-readable source code for the compiled Block Checkout component (`block-checkout/build/`) is available in the `block-checkout/src/` directory included in this plugin, and on GitHub:

* Repository: https://github.com/PazienzaApp/pazienza-woocommerce
* Block source: `block-checkout/src/`
* Build tool: `@wordpress/scripts` (webpack). Run `npm install && npm run build` inside `block-checkout/` to regenerate the compiled files.

== Installation ==

1. Make sure the **Pazienza Core** plugin is installed and active.
2. Install **Pazienza for WooCommerce** via **Plugins › Add New**, or upload the folder to `/wp-content/plugins/`.
3. Activate the plugin.
4. Go to **WooCommerce › Settings › Pazienza** and click **Connect with Pazienza** to authorise the site via OAuth.
5. Fill in your company details in the **Company** tab (business name, VAT number, SDI/PEC): these will appear as the issuer on all invoices.
6. Configure VAT rates in the **VAT Rates** tab and checkout fields in the **Checkout** tab.

== Frequently Asked Questions ==

= Do I need a Pazienza account to use this plugin? =

Yes. The plugin connects to the Pazienza Cloud API for customer sync and invoicing. Without an active account, the plugin will not work.

= Is an invoice generated automatically for every order? =

The customer sync and record creation in Pazienza happen automatically. Invoice generation can be triggered manually from the order screen, or you can enable automatic creation in the sync settings.

= Is it compatible with VAT exemption regimes (forfettario, esenzione, etc.)? =

Yes. You can configure the VAT nature code per product (N1–N7) and the fiscal regime in the settings. Pazienza correctly populates the XML fields for all regimes supported by the Sistema di Interscambio.

= Are existing customers migrated to Pazienza? =

No. Only customers who place a new order after the plugin is activated are synced. To import existing customers, use the import feature in Pazienza.

= Can I use the plugin without the WooCommerce Block Checkout? =

Yes. The plugin supports both the classic checkout (shortcode) and the new WooCommerce Block Checkout (8.x+).

= How does the consent collection at checkout work? =

If the Pazienza privacy module is active, the plugin adds a GDPR consent field to the checkout. The consent is recorded in Pazienza alongside the customer record.

== Screenshots ==

1. OAuth connection page: link your WooCommerce store to Pazienza in seconds.
2. Company settings: business name, VAT number, and billing details used as the invoice issuer.
3. Checkout settings: choose which fiscal fields to display and for which customer types.
4. VAT rate mapping: connect WooCommerce tax rates to Pazienza rates.
5. Sync settings: control when and how customers and orders are synced.
6. Order panel: sync status and invoicing actions directly in the order screen.
7. Checkout for individuals: integrated tax code (codice fiscale) field in the WooCommerce checkout flow.
8. Checkout for businesses: VAT number, SDI code, and PEC fields for business customers.

== Changelog ==

= 0.1.0 =
* Initial public release.

== Upgrade Notice ==

= 0.1.0 =
Initial public release.
