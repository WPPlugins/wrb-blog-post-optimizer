=== WRB Blog Post Optimizer ===
Contributors: writerankbuild
Tags: ai, seo, content optimization, content refresh, update posts
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.9.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rebuild old blog posts so they are easier to read and rank, then turn them into social posts. Preview every change side by side before you approve.

== Description ==

WRB Blog Post Optimizer connects your site to the Write Rank Build optimization service. Pick a post, click **Optimize with WRB**, and get a new version that keeps your words and your links, and adds:

* A short answer at the top and key takeaways
* A table of contents and scannable sections
* Tables, charts and FAQs (with FAQ schema)
* Helpful internal links to your own posts and pages
* An SEO title, meta description and image alt text (Rank Math and Yoast supported)
* Optional new featured image, three in-post images and a read-aloud audio player
* Your brand colors, picked from your theme

You see your original and the optimized version side by side. **Nothing changes on your post until you approve it**, and the original is saved so you can restore it with one click.

= Social posts =

On any published post, click **Social posts** to get ready-to-copy posts for Google Business Profile, Facebook, LinkedIn, X and Instagram, an email newsletter, and a short video script with a voiceover MP3. Nothing is posted for you; you copy what you want.

= Product Optimizer for WooCommerce =

In Products, click **Optimize product** (or use the bulk action) to rebuild product pages with what Google and AI shopping assistants look for: an answer-first summary, benefit bullets, use-case copy, a spec table, FAQs with FAQ schema, a comparison with similar products in your store, SEO title and description, image alt text and richer product structured data. Only facts already in your product are used, and you approve every change. One credit optimizes five products.

= Category Optimizer for WooCommerce =

In Products → Categories, click **Optimize category** to rebuild category pages the way top-ranking stores build them: a short intro above the product grid, top picks, a buying guide that links to your subcategories and products, FAQs with FAQ schema, a product list (ItemList) in structured data, and an SEO title and description. One credit optimizes three categories.

= Bulk optimize =

Queue many older posts at once under Posts → Bulk Optimize and approve each result when it is ready.

= Free to try =

New accounts get free posts after confirming their email. After that, optimizations use credits, which you can buy at [writerankbuild.com](https://writerankbuild.com/blog-post-optimizer/). You can also earn free credits by referring friends or by turning on an optional credit link.

== External services ==

This plugin is an interface for the **Write Rank Build** optimization service (https://writerankbuild.com). It does not work without a free Write Rank Build account and a site key.

**When data is sent:** nothing is sent until you add a site key. After that, the plugin contacts the service:

* when you open the plugin's settings, optimize or Social posts screens (to show your account and credit balance);
* when you click to optimize a post or product, or create social posts;
* once a day only if you turned on the optional credit link (to confirm the link and add your monthly credit).

**What is sent:** your site key; the post's title, content and link (for categories: the category's name, description, subcategories and related categories, and the name, link, price, rating, short description and attributes of up to 24 of its products; for products: the product's name, descriptions, price, SKU, GTIN, attributes, categories, variations, approved review text, image alt text, a few similar products from the same category, and the optional shipping and returns summaries you enter); your site name, address and tagline; and, for optimizations, a list of your published post, page and product titles and links (used to add internal links). For the credit link check, the link of one optimized post is sent and that public page is loaded to confirm the link is visible.

**How it is processed:** Write Rank Build uses AI providers (Anthropic, OpenAI and Google) to write the optimized post, social posts, images and audio, and sends the result back to your site. Images and audio are downloaded into your Media Library when you approve a result.

* Write Rank Build terms of service: https://writerankbuild.com/terms/
* Write Rank Build privacy policy: https://writerankbuild.com/privacy-policy/

== Installation ==

1. Install and activate the plugin.
2. Create a free account at https://writerankbuild.com/my-account/ and confirm your email.
3. In your account, open **Blog Post Optimizer** and click **Create site key**.
4. In WordPress, open the **Write Rank Build** menu, go to **Settings**, paste the key and click **Save and connect**.
5. Open **Write Rank Build → Optimize Post**, or hover a post in **Posts** and click **Optimize with WRB**.

== Frequently Asked Questions ==

= Will it change my post without asking? =

No. You get a side-by-side preview and nothing changes until you click Approve. Your original is saved and can be restored any time.

= Does it change my existing links? =

No. Links that are already in your post keep their exact address and attributes. The optimizer may add new internal links to your own posts and pages.

= Which SEO plugins are supported? =

The SEO title, description and focus keyword are written into Rank Math or Yoast SEO when either is active.

= What does a credit cost? =

One credit optimizes one post, including images, audio and SEO fields. Social posts use one credit per post. See current prices at https://writerankbuild.com/blog-post-optimizer/.

= What is the credit link? =

An optional line, “Optimized with WRB Blog Post Optimizer”, under your optimized posts. It is off by default. While it is on, you get one free credit per month. The link uses rel="sponsored".

= Does it work with page builders? =

It works with posts written in the block editor or the classic editor. Posts built entirely with a page builder may not optimize well.

== Screenshots ==

1. A finished optimized post, top to bottom — answer-first summary, read-aloud audio, charts, comparison tables and FAQs, all in your brand style.
2. One click to optimize: the steps run, then you preview the new version side-by-side and approve before anything changes.
3. Read-aloud audio — a natural-voice player is added to the top of every post.
4. Charts and comparison tables, generated from the facts already in your post.
5. An FAQ section with FAQ schema that can earn rich results in Google.
6. Every post opens with an answer-first summary and key takeaways.
7. Fresh in-post images and clean, scannable comparison tables.
8. Manage every tool from one Write Rank Build hub.
9. Connect your account and set your brand colors in Settings.

== Changelog ==

= 1.9.3 =
* Fixed: the "Write Rank Build" admin menu icon now displays at the correct size (it is a crisp SVG instead of a large image).

= 1.9.2 =
* New: a single **Write Rank Build** hub. Every tool — Optimize, Bulk, Social posts, Product and Category optimizers, and Settings — now lives in one menu with a dashboard, instead of being spread across the Posts and Products menus.
* Redesigned, easier-to-use screens with inline help and tooltips.
* No changes to how optimization works or to your posts.

= 1.9.1 =
* Security: structured data output is fully escaped, and all request handlers verify nonces and permissions.
* The plugin no longer changes PHP time limits.
* Notices appear only on the plugin's settings page.

= 1.9.0 =
* New: Category Optimizer for WooCommerce. Intro above the grid, top picks, buying guide, FAQs with schema, ItemList structured data and SEO fields. 1 credit optimizes 3 categories.

= 1.8.0 =
* New: Product Optimizer for WooCommerce. Answer-first summary, benefit bullets, spec table, FAQs with schema, comparison with similar products, SEO fields, image alt text and richer product structured data. 1 credit optimizes 5 products.

= 1.7.2 =
* Optimized content is sanitized before it is previewed or saved.

= 1.7.1 =
* Code cleanup for WordPress.org review.

= 1.7.0 =
* New: earn free credits with a referral link or an optional credit link.
* Settings page explains exactly when the plugin contacts Write Rank Build.

= 1.6.2 =
* Social posts: Google Business Profile, Facebook, LinkedIn, X, Instagram, email and video script with voiceover.

= 1.6.0 =
* Original links in your post are kept exactly as they were.

== Upgrade Notice ==

= 1.9.3 =
Fixes the size of the Write Rank Build admin menu icon.

= 1.9.2 =
All your WRB tools are now in one "Write Rank Build" menu with a dashboard. No changes to your posts.

= 1.7.0 =
Adds ways to earn free credits. No changes to your posts.
