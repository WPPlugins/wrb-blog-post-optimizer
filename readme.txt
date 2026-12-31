=== WRB Blog Post Optimizer ===
Contributors: writerankbuild
Tags: ai, seo, content optimization, content refresh, update posts
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.12.19
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rebuild old posts to read and rank better, keep your Google Business Profile active, and reply to reviews. Preview every change before you approve.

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

= Quotable Stats =

Open **Quotable Stats** to find a real, sourced statistic for a vague claim in a post, so Google and AI search have a concrete number to quote. The service searches the web for a credible figure and gives you the stat, the source and a ready-to-paste sentence. You choose whether to add it. One credit per lookup.

= FAQ Builder =

Open **FAQ Builder** to add a Frequently Asked Questions section, with FAQ schema, to any page or post. The questions and answers are written only from that page's own content, and you preview and approve before anything is saved. One credit per page.

You can also connect Google Search Console (read-only, optional) to start from the real questions a page already shows up for in Google. The ones you get many impressions for but few clicks are the best FAQs to add, and the FAQ Builder answers them from your page.

= GBP Autopilot =

Open **GBP Autopilot** to keep your Google Business Profile active without the busywork. Connect your Business Profile with Google, pick a location and a cadence, and the service writes short, honest updates from your own latest posts and products and publishes them to your Business Profile on schedule. It never invents an offer, price or claim, and you can post one manually any time or turn it off whenever you like.

= Review Replies =

Open **Review Replies** to draft genuine, on-brand replies to your Google reviews. Positive reviews can be replied to automatically; anything critical waits for your approval. Replies are written from your business details and the review itself, and you stay in control of what gets posted.

= Bulk optimize =

Queue many older posts at once under Posts → Bulk Optimize and approve each result when it is ready.

= Free to try =

New accounts get free posts after confirming their email. After that, optimizations use credits, which you can buy at [writerankbuild.com](https://writerankbuild.com/blog-post-optimizer/). You can also earn free credits by referring friends or by turning on an optional credit link.

== External services ==

This plugin is an interface for the **Write Rank Build** optimization service (https://writerankbuild.com). It does not work without a free Write Rank Build account and a site key.

**When data is sent:** nothing is sent until you add a site key. After that, the plugin contacts the service:

* when you open the plugin's settings, optimize or Social posts screens (to show your account and credit balance);
* when you click to optimize a post or product, or create social posts;
* once a day only if you turned on the optional credit link (to confirm the link and add your monthly credit);
* when you click "buy credits", the plugin asks the service for a one-time sign-in link (using your site key) and redirects you to your Write Rank Build account so you don't have to type a password — nothing else is sent, and the redirect only happens when you click it.

**What is sent:** your site key; the post's title, content and link (for categories: the category's name, description, subcategories and related categories, and the name, link, price, rating, short description and attributes of up to 24 of its products; for products: the product's name, descriptions, price, SKU, GTIN, attributes, categories, variations, approved review text, image alt text, a few similar products from the same category, and the optional shipping and returns summaries you enter); your site name, address and tagline; and, for optimizations, a list of your published post, page and product titles and links (used to add internal links). For the credit link check, the link of one optimized post is sent and that public page is loaded to confirm the link is visible.

**How it is processed:** Write Rank Build uses AI providers (Anthropic, OpenAI and Google) to write the optimized post, social posts, images and audio, and sends the result back to your site. Images and audio are downloaded into your Media Library when you approve a result.

**Google Business Profile (GBP Autopilot and Review Replies):** if you use these tools, you connect your Google Business Profile by signing in with Google. The connection and the calls to Google's Business Profile API are handled by the Write Rank Build service; the plugin itself sends your site key, the Business Profile location you pick and your settings (cadence and which content sources to use). On your schedule the service reads your site's public posts and products to write updates, publishes those updates to your Business Profile, and drafts replies to your reviews. Nothing is posted to Google except the updates and replies you have enabled, and you can disconnect at any time.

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

= 1.12.19 =
* New: "Redo read-aloud" button on the post editor. Edited a post after optimizing? Refresh its read-aloud audio from the current text in one click, without rewriting the post. 2 free refreshes per post, then 1 credit for 10 more.

= 1.12.18 =
* Improved: the table of contents now lists one heading per line.
* New: the optimizer skips adding a table of contents when your post or site already has one (a TOC block or shortcode in the post, or a TOC widget in a sidebar).

= 1.12.17 =
* New: start a free trial with just your email — no account or site key needed. Your 3 free posts unlock with one click from the confirmation email.
* New: one-click secure sign-in when buying credits, so purchases apply to your account without setting a password.
* Various improvements and fixes.

= 1.12.16 =
* New: Blog Writer — generate a brand-new, optimized blog post from a short brief (keyword, what it's about, highlights, audience, length, format, point of view, first-hand experience and more). Creates a draft you then run through the Optimizer. 1 credit per post.

= 1.12.5 =
* Improved: accounts with unlimited credits now show "Unlimited" in the hub and credit badge instead of a large number.

= 1.12.4 =
* Fix: FAQ Builder no longer reports an existing FAQ section when there is none on the page. It now checks the actual page content instead of relying on stored data that could linger after a FAQ section was removed.

= 1.12.3 =
* New: FAQ Builder now works on blog posts too, not just pages. On a post that was already optimized, building FAQs replaces the existing FAQ section instead of adding a second one.

= 1.12.2 =
* Fix: WordPress admin notices from other plugins no longer render inside the Write Rank Build header; they now appear below it.
* Fix: on tool pages the content now matches the header width (the hero no longer stretches wider than the panels below it).
* Fix: Quotable Stats no longer inserts a statistic inside the Quick Answer box or other callouts — it only adds to regular body paragraphs.
* New: a gentle, dismissible review prompt appears on the dashboard after you've been using the plugin for a while.

= 1.12.1 =
* Fix: optimizing a post no longer replaces an existing featured image. A new featured image is now added only when the post doesn't already have one; your own featured image is always kept.

= 1.12.0 =
* New: FAQ Builder can now add real, verified sources (citations) to factual answers. It searches published research, keeps only sources it can confirm exist, and skips anything it can't verify — never invented. A clean "References" section and citation schema are added so Google and AI answer engines trust and quote your FAQs.

= 1.11.0 =
* New: FAQ Builder can connect Google Search Console (read-only) and pull the real questions a page already shows up for, so you answer what people actually search. High-impression, low-click questions are highlighted.
* New: plain-language "how this works" instructions on the Quotable Stats, FAQ Builder, GBP Autopilot and Review Replies screens.
* Fix: Quotable Stats admin screen styling.
* Fix: Quotable Stats, GBP Autopilot and Review Replies screens now show your real credit balance even if a service call times out.
* Change: removed the one-time "New: Social posts" admin notice.

= 1.10.0 =
* New: **GBP Autopilot** — connect your Google Business Profile and auto-post honest updates from your own latest content on a schedule you set.
* New: **Review Replies** — draft and (optionally) auto-post genuine replies to your Google reviews; critical reviews wait for your approval.
* New: **Quotable Stats** — find a real, sourced statistic for a vague claim so AI search has a number to quote.
* New: **FAQ Builder** — add an FAQ section with FAQ schema to any page, answered from the page's own content.
* All new tools live in the Write Rank Build hub, use the same preview-and-approve and credit model, and only use facts already on your site.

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

= 1.12.4 =
Fixes a false "this post already has a FAQ section" message in FAQ Builder.

= 1.12.3 =
FAQ Builder now works on blog posts and replaces an already-optimized post's FAQ section instead of duplicating it.

= 1.12.2 =
Fixes other plugins' notices showing inside the WRB header, aligns content width with the header, and stops Quotable Stats from inserting inside the Quick Answer box. Adds a dismissible review prompt.

= 1.12.1 =
Fixes the optimizer replacing an existing featured image. It now keeps your own featured image and only adds one when the post has none.

= 1.12.0 =
FAQ Builder can now add real, verified sources to factual answers, with a References section and citation schema, so Google and AI answer engines trust your FAQs. Sources are confirmed to exist, never invented.

= 1.11.0 =
FAQ Builder can now pull the real questions your pages show up for from Google Search Console (optional, read-only) and answer them from your page. Also fixes Quotable Stats admin styling.

= 1.10.0 =
Adds four new tools to the Write Rank Build hub: GBP Autopilot, Review Replies, Quotable Stats and FAQ Builder. No changes to how posts are optimized.

= 1.9.3 =
Fixes the size of the Write Rank Build admin menu icon.

= 1.9.2 =
All your WRB tools are now in one "Write Rank Build" menu with a dashboard. No changes to your posts.

= 1.7.0 =
Adds ways to earn free credits. No changes to your posts.
