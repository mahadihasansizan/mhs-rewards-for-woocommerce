=== MHS Rewards for WooCommerce ===
Contributors: mahadihasansizan
Tags: woocommerce, rewards, loyalty, points, vouchers, membership, birthday, elementor
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete WooCommerce loyalty programme with points, fixed reward vouchers, membership tiers, birthday perks, point expiry, customer controls, and Elementor support.

== Description ==

**MHS Rewards for WooCommerce** is a complete loyalty programme for WooCommerce stores: customers earn points on purchases, redeem fixed-value reward vouchers, climb membership tiers based on spend, and unlock a birthday discount — all configurable from one settings screen.

Core features:

* Earn points per $1 spent, fully configurable (rate, rounding, minimum spend).
* Points are based on the final paid eligible product amount, excluding shipping and refunded/cancelled items.
* Fixed redemption tiers, fully editable from admin (defaults: 150 points = $5 off, 300 points = $10 off, 450 points = $15 off).
* Membership tiers with rolling spend qualification (defaults: Bronze, Silver, Gold).
* Birthday discounts by tier (defaults: Bronze 5%, Silver 10%, Gold 15%).
* Birthday discount month validation, minimum spend, one-use-per-birthday-month tracking, and optional auto-apply.
* One reward/discount/coupon per order non-stacking control.
* 12-month point expiry with point lots, FIFO redemption, and a customer-visible expiry table.
* Refund/cancel/fail handling for earned points, redeemed points, and birthday usage.
* My Account "Rewards" tab with balance, tier progress, birthday perk, vouchers, point expiry, and history.
* Admin customer control screen for exact point balance, birthday, manual tier override, and recent history.
* Public rewards programme page shortcode with fully editable copy, colours, and FAQs.
* Elementor support through shortcodes and a native rewards widget when Elementor is active.
* WooCommerce HPOS compatibility declaration.
* Built-in admin Guide page and a markdown copy in `/docs/guide.md`.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the plugin ZIP through Plugins > Add New > Upload Plugin.
3. Activate **MHS Rewards for WooCommerce**.
4. Go to **MHS Rewards > Settings**.
5. Review the default rules and edit any labels, tiers, FAQs, terms, colours, or visibility options to match your store.
6. Add `[mhs_rewards_program]` to a WordPress page or Elementor page to show the public programme page.

== Shortcodes ==

* `[mhs_rewards_program]` - Public rewards programme page.
* `[mhs_rewards_dashboard]` - Logged-in customer rewards dashboard.
* `[mhs_rewards_balance]` - Simple balance text.
* `[mhs_rewards_checkout_controls]` - Reward voucher and birthday discount controls for custom/Elementor cart or checkout layouts.

== Admin Guide ==

Open **MHS Rewards > Guide** for shipped documentation inside WordPress. A markdown copy is also included in `/docs/guide.md`.

== Data and Uninstall ==

Customer reward data is preserved on uninstall by default. To remove it, define `MHS_REWARDS_REMOVE_DATA` as `true` (e.g. in `wp-config.php`) before uninstalling.

== Hooks ==

Actions:

* `mhs_rewards_redemption_applied`
* `mhs_rewards_points_redeemed`
* `mhs_rewards_points_restored`
* `mhs_rewards_points_awarded`
* `mhs_rewards_points_reversed`

Filters:

* `mhs_rewards_calculated_points`
* `mhs_rewards_available_redemptions`
* `mhs_rewards_eligible_subtotal`
* `mhs_rewards_cart_eligible_product_total`
* `mhs_rewards_customer_tier_spend`
* `mhs_rewards_tier_order_eligible_total`
* `mhs_rewards_refund_eligible_total`

== Frequently Asked Questions ==

= Does this work without WooCommerce? =

No. WooCommerce must be installed and active; the plugin shows an admin notice and stays dormant otherwise.

= Will my customers lose their points if I deactivate the plugin? =

No. Deactivating only unschedules the daily maintenance cron job. All settings, balances, and history remain in the database until you either reactivate or explicitly opt in to data removal on uninstall.

= Can I run this alongside other discount/coupon plugins? =

Yes, but when the non-stacking option is enabled, customers cannot combine a coupon with an active reward voucher or birthday discount on the same order.

== Changelog ==

= 2.1.0 =
* Renamed plugin to MHS Rewards for WooCommerce.
* Added checkout controls shortcode and native Elementor checkout-control view.
* Updated shipped guide documentation.

= 2.0.0 =
* Added membership tiers, birthday discounts, point expiry lots, My Account Rewards endpoint, customer admin controls, public programme page, Guide app, Elementor widget, non-stacking rules, and expanded refund handling.

= 1.0.0 =
* Initial modular release.

== Upgrade Notice ==

= 2.1.0 =
Plugin renamed to MHS Rewards for WooCommerce. Deactivate any previous build of this plugin and activate this one — no settings are lost.
