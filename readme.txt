=== Conformo – EU Withdrawal Button for WooCommerce ===
Contributors: conformo
Tags: withdrawal, right of withdrawal, eu compliance, consumer law, woocommerce
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add the online withdrawal button required by Directive (EU) 2023/2673 to your WooCommerce shop: link, two-step form, acknowledgement and register.

== Description ==

Since 19 June 2026, online shops selling to consumers in the European Union must offer a **withdrawal function**: a clearly visible way to withdraw from a contract online, as easily as it was concluded (Directive (EU) 2023/2673, new article 11a of Directive 2011/83/EU).

Conformo – EU Withdrawal Button adds this function to WooCommerce in a few minutes, with no coding.

= What the plugin does =

* **"Withdraw from the contract here" link** in the footer of every page, in My account and on each eligible order.
* **Withdrawal page created automatically** (shortcode `[conformo_withdrawal]`).
* **Two-step form**: the customer fills in the request, then confirms it with a "Confirm withdrawal" button, as required by the directive.
* **Order check**: the order is found automatically for logged-in customers, or with the order number and email address for guests.
* **Acknowledgement email** sent to the customer on a durable medium, with the date and time of the request.
* **Email notification** to the merchant.
* **Register of requests** in WooCommerce > Withdrawals, with a "processed" status, kept as evidence.
* **Configurable withdrawal period** (14 days minimum).
* **GDPR tools**: personal data export and erasure through the WordPress privacy tools.
* Compatible with **HPOS** (High-Performance Order Storage) and the cart and checkout blocks.
* Interface in **English and French**.

= Need more EU compliance? =

The full Conformo plugin, available on [conformiteue.com](https://conformiteue.com), also covers product safety information (GPSR), the 30-day lowest price (Omnibus Directive) and accessibility checks (European Accessibility Act). Requests and settings are kept when you switch.

= Disclaimer =

This plugin helps merchants comply with EU law. It does not constitute legal advice.

== Installation ==

1. In WordPress, go to Plugins > Add New, search for "Conformo withdrawal" and click Install, then Activate. WooCommerce must be active.
2. A "Withdrawal" page is created and the link appears in the footer.
3. Go to WooCommerce > Conformo to check the notification email and the withdrawal period.
4. Requests appear in WooCommerce > Withdrawals.

== Frequently Asked Questions ==

= Is the withdrawal button mandatory? =

Yes, for shops that sell online to consumers in the EU, from 19 June 2026 (Directive (EU) 2023/2673).

= Can I move the link elsewhere? =

Yes. You can turn off the footer link in the settings and add a link to the withdrawal page in your menu or footer widget. The link in My account and on orders stays active.

= My theme already has a footer link to the withdrawal page. =

Turn off "Link in the footer" in WooCommerce > Conformo to avoid a duplicate.

= Does the plugin refund the customer automatically? =

No. The plugin records the request, informs both parties and keeps evidence. The refund is done as usual in WooCommerce.

= What happens to my data if I delete the plugin? =

Withdrawal requests are kept by default because they are legal evidence. You can choose to delete everything in the settings before deleting the plugin.

= Does the plugin send data to an external service? =

No. Everything stays in your WordPress database. The only external link is the "See the full version" button on the settings page.

== Screenshots ==

1. The "Withdraw from the contract here" link and the withdrawal form.
2. The confirmation step.
3. The register of withdrawal requests.
4. The settings page.

== Changelog ==

= 1.0.1 =
* Security: nonce verification on every withdrawal form submission.
* Translations are now provided through translate.wordpress.org.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.1 =
Security improvement on the withdrawal form.

= 1.0.0 =
First release.
