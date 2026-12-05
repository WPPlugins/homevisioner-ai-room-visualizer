=== HomeVisioner: AI Room Visualizer ===
Contributors: homevisioner
Tags: room visualizer, woocommerce, furniture, home decor, ai
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 8.0
WC tested up to: 11.2

Let shoppers see your products in their own room. Adds a "See it in your room" button to product pages and a HomeVisioner page to WooCommerce.

== Description ==

**Let customers see your products in their home with AI. Boost sales, more confidence, fewer returns.**

HomeVisioner is a WooCommerce AI room visualizer that adds a **See it in your room** button to product pages. Shoppers upload a room photo and get an AI-generated preview of your product in their own space, helping them decide faster, boosting conversions and reducing returns. They can add the product to their cart straight from the result. Works with your existing product images, no 3D models or coding needed. Supports rugs, furniture, carpets, home décor, wall art, lighting, tiles, flooring and wallpaper. Capture leads, track visualizations and see attributed orders and revenue in your HomeVisioner panel.

* Preview products in real rooms with a single photo
* Compare original and AI rooms with a before & after slider
* Analytics show visualizations, top-performing products, leads and attributed revenue
* Supports multiple product categories in one storefront widget
* Connect in minutes from WooCommerce → HomeVisioner, no coding required

👉 **See it live:** open any product in our [WooCommerce demo store](https://demo.homevisioner.com) and click "See it in your room".

### Why stores use HomeVisioner

* **Shoppers buy with confidence.** They see your actual product in their own space, instead of imagining it.
* **No 3D models, no AR app.** HomeVisioner works from the product images you already have. Nothing to install for the shopper, and it works on phones.
* **Add to cart from the result.** The button next to the picture adds the product, with the chosen variation, to the cart.
* **Leads, not just previews.** After a few free previews the shopper leaves an email to keep going (with a separate, optional checkbox for marketing). You see every contact in the panel.
* **Know what it is worth.** The analytics show visualizations, leads, and the orders and revenue from shoppers who used the visualizer.

### Everything you need

* **"See it in your room" button** on single product pages, styled to match your brand with a live preview in the panel.
* **Variable products supported:** the visualization follows the colour, size or pattern the shopper has chosen.
* **Show it where it matters:** turn the button on for whole categories or for single products.
* **Customers and leads** collected in the visualizer, with consent kept separately.
* **Analytics and order attribution** from your WooCommerce orders (read-only).
* **Gallery** of every room your shoppers have visualized.
* **Account emails you control:** welcome, usage alerts, plan changes and a monthly summary.
* **Waitlist:** if your monthly limit is reached, a shopper can ask to be told, and gets one email when previews work again.
* **22 shopper languages** in the button and window, following your storefront's language. The admin panel speaks 18 languages.
* **HPOS compatible** (WooCommerce High-Performance Order Storage).

### Set up in two minutes

1. Install and activate the plugin.
2. Go to **WooCommerce → HomeVisioner** and click **Connect store**.
3. Approve read-only access on WooCommerce's own consent screen.

Then click **Open HomeVisioner** on the same page to choose which products show the button and how it looks. There is no separate login or password; the panel opens in a new tab, signed in from WordPress.

### Light and safe by design

* **Read-only access.** HomeVisioner reads products and orders through a read-only WooCommerce REST API key. It never writes to your store.
* **No theme changes.** The plugin edits no theme files and adds no templates or database tables.
* **Clean removal.** Disconnect or delete the plugin and its key is revoked and its settings are removed.
* **Privacy first for shoppers.** A random visitor id in localStorage, no cookies. Before upload, a check on the shopper's own device makes sure the photo shows a room, not a person.

### Plans

Start on the **Free plan**: 20 visualizations a month, a customizable storefront widget, lead capture and the analytics dashboard, with no card needed. When you need more, the paid **Starter**, **Growth** and **Pro** plans add more visualizations and features (from Growth on, result images carry no watermark; Pro shows your own logo), and Starter comes with a **14-day free trial**. Plans are billed monthly by card through Stripe, with no yearly commitment, and you can change or cancel them anytime on the panel's Billing page. [Plans and current prices](https://www.homevisioner.com/woocommerce).

### Support

Questions or ideas? Post in the [support forum](https://wordpress.org/support/plugin/homevisioner-ai-room-visualizer/) or use the chat inside the HomeVisioner panel. We read and answer every message.

HomeVisioner is also available for Shopify and ikas stores. Learn more at [homevisioner.com](https://www.homevisioner.com).

== External services ==

This plugin relies on the HomeVisioner service at https://panel.homevisioner.com, operated by HomeVisioner. The visualization, the panel and the analytics run there; without it the plugin does nothing. [Terms](https://www.homevisioner.com/agb) · [Privacy policy](https://www.homevisioner.com/privacy) · [Data processing addendum](https://www.homevisioner.com/dpa)

What is sent, and when:

* **Connecting** (only after you click "Connect store"): your store address, the return address and a one-time code. On WooCommerce's own consent screen you approve a **read-only** REST API key for HomeVisioner. The plugin then sends the code, store address, plugin version and site language.
* **While connected:** with that key the service reads products (names, images, variations, categories), store currency and orders, including the billing email, used only to match orders to shoppers who used the visualizer. It never writes to your store.
* **On product pages:** shoppers' browsers load the button script, its styles and images from panel.homevisioner.com, check whether the button is on for the product, and send view and button counts with the product and variation id and a random visitor id (localStorage, no cookie). When a shopper uses the button, the room photo, chosen variation, email if entered, add-to-cart and feedback are sent to HomeVisioner; room photos are processed by its AI image providers. Add to cart itself goes to your store.
* **WooCommerce → HomeVisioner page:** your server fetches a signed summary (plan, usage, last 30 days) from the service, cached for five minutes, only while the page is open.
* **Open HomeVisioner:** opens the panel in a new tab with a signed link (store address, time, page) valid for two minutes; the session lasts one hour.
* **Disconnect, deactivate or delete:** a signed notice with the store address, time and plugin version or reason. Nothing is sent if the store was never connected.
* **Emails:** account emails go to the contact address you set in the panel; a shopper who asked to be told when previews work again gets one email.

Other services:

* **Google MediaPipe** (in the shopper's browser): before upload, a face detector checks that the photo shows a room, not a person. Its code comes from jsDelivr and its model from Google Cloud Storage; the photo is never sent to either, but the download reveals the shopper's IP address and browser. jsDelivr [terms](https://www.jsdelivr.com/terms), [privacy](https://www.jsdelivr.com/terms/privacy-policy-jsdelivr-net); Google [terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy).
* **Stripe** (in the panel, for paid plans): checkout and billing portal; card details are entered at Stripe, never at HomeVisioner. [Services agreement](https://stripe.com/legal/ssa), [privacy](https://stripe.com/privacy).
* **Crisp** (in the panel): support chat; loads with your store name and plan, and receives what you type. [Terms](https://crisp.chat/en/terms/), [privacy](https://crisp.chat/en/privacy/).

Please mention this processing in your store's privacy policy.

== Installation ==

1. Make sure WooCommerce 8.0 or newer is installed and active, and that your store is served over HTTPS.
2. Upload the plugin through Plugins → Add New → Upload Plugin, or install it from the WordPress plugin directory, and activate it.
3. Go to WooCommerce → HomeVisioner and click **Connect store**.
4. Approve read-only access on WooCommerce's consent screen. You are brought back to WooCommerce → HomeVisioner, which now shows your store as connected.
5. Click **Open HomeVisioner**. The panel opens in a new tab; check its Products and Settings pages, which decide on which product pages the button appears and how it looks.

== Frequently Asked Questions ==

= Can I try it before installing? =

Yes. Open any product in our [demo store](https://demo.homevisioner.com) and click "See it in your room".

= What does it cost? =

There is a Free plan, and paid Starter (with a 14-day free trial), Growth and Pro plans billed monthly, which you can change or cancel anytime. [Plans and prices](https://www.homevisioner.com/woocommerce).

= Does it change my theme? =

No. It edits no theme files and adds no templates; deactivating the plugin removes the button.

= What access does HomeVisioner get to my store? =

A read-only WooCommerce REST API key, approved on WooCommerce's own consent screen. It can read products and orders, never change them.

= Why does it need HTTPS? =

WooCommerce only issues REST API keys over HTTPS, so the store must be served over HTTPS to connect.

= How do I disconnect or remove it? =

Click **Disconnect** in WooCommerce → HomeVisioner, or delete the plugin: the API key is revoked and the plugin's settings are removed. Data kept by HomeVisioner is handled under its [privacy policy](https://www.homevisioner.com/privacy).

= Why does the panel open in a new tab? =

The HomeVisioner panel runs on its own site, panel.homevisioner.com. It opens already signed in from WordPress, with no separate password.

= Which languages does it support? =

The shopper's button and window speak 23 languages and the HomeVisioner panel 18, following your store's language.

= Where can I find more answers? =

See the [WooCommerce FAQ on our website](https://www.homevisioner.com/woocommerce), or ask in the [support forum](https://wordpress.org/support/plugin/homevisioner-ai-room-visualizer/).

== Screenshots ==

1. Shoppers upload a photo of their room and see your product in it, then add it to cart from the result.
2. One visualizer for every category: rugs, furniture, flooring and home décor, from your existing product images.
3. Mobile-friendly room previews in three steps: upload, generate, preview and buy.
4. Setup: install the plugin, connect your store in WooCommerce → HomeVisioner, then open the HomeVisioner panel and style the button to match your brand with a live preview.
5. Choose where the widget appears, by category or by product.
6. Capture customer leads: shoppers leave their email in the visualizer, and you see them in the HomeVisioner panel.
7. Track visualizations, leads, orders and revenue in the HomeVisioner panel; WooCommerce → HomeVisioner shows your plan, usage and the last 30 days at a glance.

== Changelog ==

= 1.0.1 – 2026-12-05 =
* Fixed: the "See it in your room" button was missing for visitors on stores that use WP Rocket (or another plugin that minifies JavaScript). The optimised copy of the HomeVisioner script lost the store's connection details, so the button showed only to logged-in administrators. The script is now excluded from minification and no longer depends on its own address. If the button is still missing after updating, clear your cache plugin's cache once.
* The shopper's button and window now also speak Hungarian (23 languages).

= 1.0.0 – 2026-11-19 =
* First stable release. It works exactly as 0.1.1 did; nothing changes for your store when you update.

= 0.1.1 – 2026-11-12 =
* WooCommerce → HomeVisioner is now a summary page (plan, usage, last 30 days) with an Open HomeVisioner button. The HomeVisioner panel opens in a new tab on panel.homevisioner.com, signed in through a one-time link from WordPress, instead of inside a frame in WP admin.
* Quick links open the panel's Products, Settings, Analytics and Billing pages directly.
* Translations are no longer bundled with the plugin; WordPress loads them from translate.wordpress.org.

= 0.1.0 – 2026-11-08 =
* First release: connect the store with a read-only WooCommerce REST API key, the "See it in your room" button on single product pages (including variable products) with add to cart from the result, the HomeVisioner screens in WooCommerce → HomeVisioner, disconnect and uninstall clean-up, Turkish translation.

== Upgrade Notice ==

= 1.0.1 =
Fixes the button not showing to visitors on stores that use WP Rocket or another JavaScript minifier. Recommended for every store with a caching plugin.

= 1.0.0 =
First stable release. Nothing changes in how the plugin works, so the update is safe to install.
