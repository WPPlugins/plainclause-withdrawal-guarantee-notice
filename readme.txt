=== Plainclause EU Withdrawal Button & Legal Guarantee Notice for WooCommerce ===
Contributors: plainclause
Tags: withdrawal button, eu withdrawal, right of withdrawal, legal guarantee, widerrufsbutton
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

EU withdrawal button for WooCommerce with a confirm step and acknowledgement email, plus the official EU legal guarantee notice.

== Description ==

Two EU consumer-law changes now apply to most online shops that sell to consumers in the EU:

* **Online withdrawal function** (Article 11a of Directive 2011/83/EU, inserted by Directive (EU) 2023/2673, applicable from 19 June 2026). Consumers must be able to withdraw from an online contract through a clearly labelled function, a short withdrawal statement and a "confirm withdrawal" step, and must receive an acknowledgement of receipt on a durable medium.
* **Harmonised notice on the legal guarantee of conformity** (Directive (EU) 2024/825 and Commission Implementing Regulation (EU) 2025/1960, applicable from 27 September 2026). Traders inform consumers about the legal guarantee with an official notice that must not be edited.

This plugin adds both to WooCommerce, with no external services and no tracking.

The button goes by different names across the EU: *Widerrufsbutton* or *Widerruf-Button* for the Widerruf (German), *bouton de rétractation* (French), *herroepingsknop* (Dutch), *botón de desistimiento* (Spanish), *pulsante di recesso* (Italian). The labels are editable, so you can use the wording your country prescribes.

= Why this one =

* **Both new EU duties in one plugin.** The withdrawal function (from 19 June 2026) and the legal guarantee notice (from 27 September 2026), set up on one settings tab.
* **The two-step flow the directive describes.** Statement form, then a separate "Confirm withdrawal" step, then an acknowledgement email with the date and time of submission.
* **A typo never blocks a withdrawal.** Statements are always accepted and recorded; unmatched order numbers or emails are flagged for you instead of rejected.
* **A record you can show.** Every statement is logged under WooCommerce > Withdrawals and added to the order as a note.
* **Private by design.** No external services, no tracking, no data leaves your site.

= Withdrawal function =

* A withdrawal page is created on activation, labelled "Withdraw from contract here" (editable, translatable).
* Two steps, as the directive describes: the consumer enters or confirms their name, the order and the email for the confirmation, then presses "Confirm withdrawal".
* An acknowledgement email with the content of the statement and the date and time of submission is sent immediately (editable under WooCommerce > Settings > Emails).
* The shop gets a notification email, an order note, and a list of all statements under WooCommerce > Withdrawals with a "Mark processed" action.
* Logged-in customers pick their order from a list. Guests type the order number.
* The button appears in the site footer, on eligible orders in My Account and in customer order emails (each optional), and anywhere with the `[ewbgn_withdrawal_button]` shortcode.
* Statements are always accepted and recorded. Late statements are flagged for you, not blocked.
* Works with High-Performance Order Storage and sequential order number plugins.

= Legal guarantee notice =

* Shows the official notice image you select on product pages, the cart, the checkout or as a footer link, or anywhere with `[ewbgn_guarantee_notice]`.
* Display as a thumbnail or text link that opens the full notice in one click, or as the full notice.
* Links to the official EUR-Lex language versions of the notice so you can pick the right language.

= Pro add-on (optional) =

Everything in this plugin works without it. A separate paid add-on adds:

* All 24 official legal guarantee notice images, bundled, with each visitor shown the notice in their language automatically.
* CSV export of withdrawal statements.

[Plainclause Withdrawal & Guarantee Notice Pro](https://checkout.freemius.com/plugin/42813/plan/74520/) costs from $29 a year for one site, or [$79 once for a lifetime licence](https://checkout.freemius.com/plugin/42813/plan/74520/?billing_cycle=lifetime), with a 30-day money-back guarantee. It is sold by Freemius, our reseller and merchant of record.

= More from Plainclause =

* [Plainclause Sequential Order Numbers for WooCommerce](https://wordpress.org/plugins/plainclause-order-numbers/): clean, gap-free order numbers with your own prefix.
* [Plainclause Store Vacation & Holiday Mode for WooCommerce](https://wordpress.org/plugins/plainclause-store-hours-vacation/): vacation mode that pauses orders, keeps products visible and reopens on schedule.
* [Plainclause Custom Order Status for WooCommerce](https://wordpress.org/plugins/plainclause-custom-order-status/): add your own order statuses with colours, emails and bulk actions.

= Important =

This plugin is a tool, not legal advice. It does not make your shop compliant by itself: check the wording and the withdrawal period that apply in the countries you sell to, and your own terms. Some Member States prescribe specific wording for the button; you can change the labels in the settings.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to WooCommerce > Settings > EU Withdrawal & Guarantee.
3. Check the withdrawal page, the withdrawal period and the labels.
4. For the notice: open the official notice in your language from the links on the settings page, save the colour image from Annex I, upload it to the Media Library, select it and enable the notice.

== Frequently Asked Questions ==

= Does the consumer have to give a reason? =

No. The form asks only for what Article 11a lists: name, the contract (order) and the email for the confirmation. An optional field lets them name specific items.

= What happens if the order number or email does not match? =

The statement is still recorded and acknowledged, and the shop notification says it was not matched automatically, so a typo never blocks a valid withdrawal. You can switch on strict matching in the settings.

= Does the plugin refund orders automatically? =

No. Refunds and returns stay in your normal WooCommerce workflow. The statement is attached to the order as a note.

= Can I translate the texts? =

Yes. All texts are translatable, and the button and confirmation labels can be changed in the settings.

= Does the plugin send data anywhere? =

No. It makes no external requests. Statements are stored in your WordPress database.

= Does it work with block themes and the checkout block? =

Yes. It is tested with a block theme (Twenty Twenty-Five) and the checkout block, and it also uses the standard WooCommerce hooks that classic themes use. Both the button and the notice can be placed anywhere with a shortcode.

= Why do I have to upload the notice image myself? =

The notice is an official image published by the European Union that must not be edited. You choose the language version that fits your shop.

== Screenshots ==

1. Step 1: the withdrawal statement form. Logged-in customers pick their order; guests type the order number.
2. Step 2: the separate "Confirm withdrawal" step.
3. The receipt shown after confirmation. The same details go out by email immediately.
4. Every statement is logged under WooCommerce > Withdrawals, with a "Mark processed" action.
5. Settings: labels, withdrawal period, where the button appears, and the guarantee notice.
6. The EU legal guarantee notice on a product page, as a thumbnail.
7. The full official notice opens in one click.

== Changelog ==

= 1.0.4 =
* Listing update and a "Rate this plugin" link on the Plugins screen. No other changes.

= 1.0.3 =
* Listing update: clearer name and description, and a live preview on WordPress.org. No code changes.

= 1.0.2 =
* Added a link to the optional Pro add-on (Plugins screen and notice settings). No other changes.

= 1.0.1 =
* Fix: the guarantee notice could appear twice on product pages in block themes.
* Tweak: clearer form field styling.

= 1.0.0 =
* First release: online withdrawal function with acknowledgement emails, statement log, and the harmonised legal guarantee notice display.
