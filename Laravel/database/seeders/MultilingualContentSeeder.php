<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideCategoryTranslation;
use App\Models\GuideTranslation;
use App\Models\Plan;
use App\Models\PlanTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class MultilingualContentSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('guide_category_translations')
            || ! Schema::hasTable('guide_translations')
            || ! Schema::hasTable('plan_translations')
        ) {
            return;
        }

        $this->seedPlans();
        $this->seedGuideCategories();
        $this->seedGuides();
    }

    private function seedPlans(): void
    {
        $translations = [
            'personal' => [
                'name' => 'Personal',
                'tagline' => 'Ideal for 1 business website, company profile, or personal blog.',
                'features' => [
                    '1 active WordPress website',
                    'Unlimited target languages',
                    'Zero per-word monthly fees',
                    'Compatible with all WordPress themes & plugins',
                    'Automatic theme & plugin interface translation',
                    'Indexable localized URLs, hreflang & sitemaps',
                    '1 year of official Pro updates & support',
                ],
            ],
            'business' => [
                'name' => 'Business',
                'tagline' => 'Built for growing stores, businesses, and up to 5 active websites.',
                'features' => [
                    '5 active WordPress websites',
                    'Unlimited target languages',
                    'Zero per-word monthly fees',
                    'Works across builders, stores & custom plugins',
                    'Brand glossary & manual edit lock',
                    'Google-compliant indexable SEO & XML sitemaps',
                    '1 year of priority updates & fast support',
                ],
            ],
            'agency' => [
                'name' => 'Agency',
                'tagline' => 'One-time Lifetime license with unlimited client sites and White-Label.',
                'features' => [
                    'Unlimited client websites',
                    'Lifetime license with one-time payment',
                    'Unlimited target languages on every site',
                    'Full Agency White-Label rebranding',
                    'Priority Pro updates forever',
                    'All WordPress themes, plugins & SEO unlocked',
                    'VIP agency priority support',
                ],
            ],
        ];

        foreach ($translations as $slug => $data) {
            $plan = Plan::query()->where('slug', $slug)->first();
            if (! $plan) {
                continue;
            }

            PlanTranslation::query()->updateOrCreate(
                ['plan_id' => $plan->id, 'locale' => 'en'],
                [
                    'name' => $data['name'],
                    'tagline' => $data['tagline'],
                    'features' => $data['features'],
                ]
            );
        }
    }

    private function seedGuideCategories(): void
    {
        $categories = [
            'memulai' => [
                'name' => 'Getting Started',
                'slug' => 'getting-started',
                'description' => 'Quick steps to install MultiBasa, add your first language, and activate your license.',
            ],
            'konfigurasi-ai' => [
                'name' => 'AI Setup & Billing',
                'slug' => 'ai-providers-byok',
                'description' => 'How to claim a free AI API key (Gemini, DeepL, OpenAI) and keep translation costs ultra-low.',
            ],
            'seo-url' => [
                'name' => 'International SEO',
                'slug' => 'international-seo-urls',
                'description' => 'Help your translated pages rank on global Google searches with clean URLs, hreflang, and sitemaps.',
            ],
            'woocommerce-elementor' => [
                'name' => 'WooCommerce & Elementor',
                'slug' => 'woocommerce-elementor',
                'description' => 'Translate WooCommerce product catalogs and Elementor pages cleanly without breaking layouts.',
            ],
            'gettext-tema' => [
                'name' => 'Themes & Plugins',
                'slug' => 'themes-plugins-gettext',
                'description' => 'Translate theme buttons, navigation labels, and WooCommerce interface text inside WordPress.',
            ],
        ];

        foreach ($categories as $idSlug => $data) {
            $category = GuideCategory::query()->where('slug', $idSlug)->first();
            if (! $category) {
                continue;
            }

            GuideCategoryTranslation::query()->updateOrCreate(
                ['guide_category_id' => $category->id, 'locale' => 'en'],
                [
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                ]
            );
        }
    }

    private function seedGuides(): void
    {
        $guides = [
            'quickstart-instalasi' => [
                'title' => '3-Step Quickstart: Install MultiBasa & Launch a Multilingual WordPress Site',
                'slug' => 'installation-quickstart',
                'excerpt' => 'Follow this straightforward 3-step guide to install MultiBasa, connect a free AI key, and publish a fast multilingual WordPress website in under 5 minutes.',
                'author_role' => 'Product Guide',
                'image_alt' => 'MultiBasa WordPress quick installation and setup wizard guide',
                'meta_title' => '3-Step Quickstart: Install MultiBasa on WordPress | MultiBasa',
                'meta_description' => 'Install MultiBasa on WordPress in 3 easy steps, complete the 5-minute setup wizard, and translate pages without monthly per-word fees.',
                'focus_keywords' => 'install multibasa wordpress, wordpress multilingual setup guide, translate wordpress site without monthly fees',
                'content_html' => <<<'HTML'
<p>Turning a WordPress website multilingual should not require complex server work or recurring per-word subscriptions. MultiBasa saves every translated page directly inside your own WordPress hosting, keeping your site fast and ensuring your translations remain yours forever.</p>
<p>Before starting, confirm that your site runs WordPress 6.4 or newer, PHP 8.0 or newer, and uses pretty <strong>Permalinks</strong> (anything other than Plain). Then follow these three quick steps.</p>

<h2 id="upload-activate">Step 1: Upload and Activate the Plugin</h2>
<p>Download <code>multibasa.zip</code> from our <a href="/en/pricing">Pricing &amp; Download page</a> (or download the Pro package from your Customer Portal if you already purchased a license):</p>
<ol>
  <li>Open your WordPress Admin dashboard and go to <strong>Plugins &rarr; Add New Plugin</strong>.</li>
  <li>Click <strong>Upload Plugin</strong> at the top, select the <code>.zip</code> file, and click <strong>Install Now</strong>.</li>
  <li>Click <strong>Activate Plugin</strong>. MultiBasa sets up its local translation storage automatically without changing your existing posts or theme layout.</li>
</ol>

<h2 id="setup-wizard">Step 2: Complete the 5-Minute Setup Wizard</h2>
<h3 id="wizard-sections">Five Quick Setup Sections</h3>
<p>Click <strong>MultiBasa</strong> in your WordPress sidebar to launch the guided setup. Complete five quick items:</p>
<ol>
  <li><strong>Choose Edition:</strong> Continue immediately with the Free Edition (1 target language with all core features active) or paste your Pro license key for unlimited languages.</li>
  <li><strong>Select Languages:</strong> Pick your site's original language and choose the target languages you want to offer visitors (such as English, Spanish, Japanese, or Arabic).</li>
  <li><strong>Connect Your AI Key:</strong> Choose Google Gemini, DeepL, or OpenAI, paste your API key, and click Test Connection. Need a free key first? Follow our <a href="/en/docs/byok-ai-provider-setup">free Google AI Studio API key guide</a>.</li>
  <li><strong>Preview Your Language Switcher:</strong> Choose where visitors switch languages, whether in your top menu, floating in a corner, or inside an Elementor header widget.</li>
  <li><strong>Review Site Content:</strong> MultiBasa scans your pages, blog posts, WooCommerce products, and theme text so you can see everything ready to translate.</li>
</ol>

<h2 id="translate-one-click">Step 3: Translate Your Site in One Click</h2>
<p>Click <strong>Start Translation</strong>. MultiBasa translates your content in small batches in the background so your hosting stays responsive. You can safely close the browser tab while the queue completes.</p>
<h3 id="review-manual-edits">Review Translations &amp; Lock Manual Tweaks</h3>
<p>Once finished, each translated page is immediately accessible under its language folder and can be refined anytime inside the manual editor to keep your custom phrasing locked.</p>
<blockquote>Tip: Once finished, visit your live website, switch to your new language folder (for example <code>/en/</code> or <code>/ja/</code>), and review key pages. Any sentence you polish manually in MultiBasa locks automatically so future AI runs never overwrite your wording.</blockquote>
HTML,
            ],

            'byok-konfigurasi-ai' => [
                'title' => 'How to Get a Free Google AI Studio API Key & Pick the Most Affordable AI Engine',
                'slug' => 'byok-ai-provider-setup',
                'excerpt' => 'New to AI API keys? Claim a free Google Gemini key in 2 minutes, compare real usage costs across Gemini, DeepL, and OpenAI, and see how MultiBasa keeps your key safe.',
                'author_role' => 'Product Guide',
                'image_alt' => 'How to claim a free Google Gemini API key and compare AI providers in MultiBasa',
                'meta_title' => 'Get a Free Google AI Studio API Key for MultiBasa | MultiBasa',
                'meta_description' => 'Step-by-step beginner guide to creating a free Google Gemini API key, comparing Gemini, DeepL, and OpenAI pricing, and keeping keys encrypted in WordPress.',
                'focus_keywords' => 'free google gemini api key wordpress, affordable wordpress ai translation, byok ai translator setup',
                'content_html' => <<<'HTML'
<p>MultiBasa never charges recurring per-word translation rent. Instead, you connect your own account from an official AI provider and pay only real usage fees directly to them. For most blogs and small business sites, official free quotas are more than enough to translate the entire site at zero extra cost.</p>

<h2 id="free-gemini-key">Create a Free API Key in Google AI Studio</h2>
<p>Google AI Studio includes a generous official free tier for modern models like <strong>Gemini 4 Hydrogen</strong> and <strong>Gemini 3.5 Flash Lite</strong>. Here is how to get your key in two minutes:</p>
<ol>
  <li>Visit <strong>aistudio.google.com</strong> and sign in with your Google account.</li>
  <li>Select <strong>Get API key</strong> in the left menu and click <strong>Create API key</strong>.</li>
  <li>Copy the generated key (it starts with <code>AIzaSy...</code>).</li>
  <li>In WordPress Admin, open <strong>MultiBasa &rarr; AI Providers</strong>, pick <strong>Google Gemini</strong>, paste your key, and click <strong>Test Connection &amp; Save</strong>.</li>
</ol>

<h2 id="compare-providers">Quick Comparison of Supported AI Providers</h2>
<h3 id="choose-provider-fit">Pick the Engine That Matches Your Site Budget</h3>
<p>You can switch AI providers at any time inside MultiBasa without losing a single existing translation:</p>
<ul>
  <li><strong>Google Gemini (Recommended for most sites):</strong> Offers a free official quota. On paid usage for very large stores, costs average around $0.07 to $0.10 per 1 million characters.</li>
  <li><strong>DeepL API:</strong> Includes up to 500,000 free characters every month. Especially strong for crisp, natural phrasing across European languages and Japanese.</li>
  <li><strong>OpenAI, Groq &amp; OpenRouter:</strong> Great if you already maintain credits there or want finely tailored marketing copy tone.</li>
  <li><strong>LibreTranslate (Self-Hosted):</strong> 100% free and unlimited for organizations that prefer running translation strictly on private internal servers.</li>
</ul>

<h2 id="api-key-security">How MultiBasa Keeps Your API Key Safe</h2>
<p>The moment you save your key, MultiBasa encrypts it inside your WordPress database using strong AES-256-GCM encryption. Your plain key is never exposed in frontend HTML, never shared with MultiBasa servers, and never visible to site visitors.</p>
<blockquote>Cost-saving tip: Register your brand names in <strong>Glossary</strong> first and install official WordPress language packs under <a href="/en/docs/gettext-themes-plugins-l10n">Themes &amp; Plugins</a> so your AI quota goes strictly toward your unique business copy.</blockquote>
HTML,
            ],

            'seo-hreflang-sitemaps' => [
                'title' => 'Multilingual WordPress SEO Guide: Help Your Translated Pages Rank on Global Google',
                'slug' => 'international-seo-hreflang-sitemaps',
                'excerpt' => 'Learn why many multilingual websites fail to bring international traffic and how MultiBasa automates clean language URLs, hreflang tags, and XML Sitemaps for Google.',
                'author_role' => 'SEO Guide',
                'image_alt' => 'International WordPress SEO guide covering clean URLs, hreflang tags, and XML sitemaps',
                'meta_title' => 'Multilingual WordPress SEO Guide: URLs, Hreflang & Sitemaps | MultiBasa',
                'meta_description' => 'Rank translated WordPress pages on international Google searches using clean language folders, automatic hreflang tags, and dedicated XML sitemaps.',
                'focus_keywords' => 'multilingual wordpress seo guide, wordpress hreflang setup, multilingual xml sitemap google',
                'content_html' => <<<'HTML'
<p>Translating your pages is only half the win. The real goal is bringing overseas buyers straight from Google Search to your products and articles. Many browser-based translation widgets only swap words using JavaScript after load, which means Google still sees only your original language.</p>

<h2 id="localized-urls">1. Clean, Separate URLs for Every Language</h2>
<h3 id="language-url-structure">Folder Structure &amp; Localized Slugs</h3>
<p>Google recommends giving every language its own permanent URL. MultiBasa organizes your site into clean language folders and automatically translates URL slugs into each target language:</p>
<ul>
  <li>Indonesian: <code>yoursite.com/produk/kopi-gayo/</code></li>
  <li>English: <code>yoursite.com/en/product/gayo-coffee/</code></li>
  <li>Japanese: <code>yoursite.com/ja/製品/ガヨコーヒー/</code></li>
  <li>Arabic: <code>yoursite.com/ar/منتج/قهوة-غايو/</code> (automatically switches layout to right-to-left)</li>
</ul>

<h2 id="hreflang-canonical">2. Automatic Google Language Signals (hreflang) &amp; Canonicals</h2>
<p>To prevent Google from treating translated versions as duplicate content, MultiBasa automatically inserts reciprocal <code>hreflang</code> and self-referencing <code>canonical</code> tags on every indexable page.</p>
<h3 id="seo-plugin-compatibility">Yoast SEO, Rank Math &amp; AIOSEO Compatibility</h3>
<p>There is zero manual code to maintain, and everything works smoothly alongside Yoast SEO, Rank Math, and All in One SEO including localized SEO titles and meta descriptions.</p>

<h2 id="submit-sitemaps">3. Submit Your Multilingual Sitemap to Google Search Console</h2>
<p>Each active language receives its own child XML sitemap inside <code>/wp-sitemap.xml</code> (such as <code>/wp-sitemap-multibasa-en-1.xml</code>).</p>
<h3 id="search-console-steps">Submit Sitemaps in Google Search Console</h3>
<ol>
  <li>Open <strong>Google Search Console</strong> for your website domain.</li>
  <li>Click <strong>Sitemaps</strong> in the left sidebar.</li>
  <li>Enter <code>wp-sitemap.xml</code> and click <strong>Submit</strong>.</li>
</ol>
<blockquote>SEO checklist: After bulk-translating key landing pages or best-selling products, spend two minutes reviewing translated SEO titles and meta descriptions so they match how overseas shoppers search. Running an online store? Continue to our <a href="/en/docs/woocommerce-hpos-multilingual">WooCommerce multilingual guide</a>.</blockquote>
HTML,
            ],

            'woocommerce-hpos' => [
                'title' => 'How to Run a Multilingual WooCommerce Store Without Duplicating Inventory',
                'slug' => 'woocommerce-hpos-multilingual',
                'excerpt' => 'Translate WooCommerce products, size and color variations, shop archives, carts, and checkout cleanly on modern HPOS stores while keeping a single synced stock count.',
                'author_role' => 'Product Guide',
                'image_alt' => 'Multilingual WooCommerce store setup keeping product inventory synced across languages',
                'meta_title' => 'Multilingual WooCommerce Store Guide Without Duplicate Stock | MultiBasa',
                'meta_description' => 'Translate WooCommerce products, variations, shop grids, cart, and checkout on modern HPOS stores with one unified inventory and zero 404 errors.',
                'focus_keywords' => 'multilingual woocommerce store, translate woocommerce products, woocommerce hpos translation plugin',
                'content_html' => <<<'HTML'
<p>Inventory sync is the biggest headache when taking a WooCommerce store international. Older multilingual plugins duplicate every product into separate database posts for each language, which frequently leads to mismatched stock counts and messy order reports.</p>

<h2 id="single-inventory">One Product Catalog, Multiple Languages, Always Synced</h2>
<p>MultiBasa never clones your products. You continue managing a single product catalog and a single inventory count inside WooCommerce. MultiBasa stores only the translated text for titles, short and long descriptions, product categories, tags, and variation attributes like <em>Color</em> and <em>Size</em>.</p>

<h2 id="smooth-checkout">Shop, Cart, Checkout &amp; My Account Without 404 Errors</h2>
<h3 id="hpos-checkout-support">Modern WooCommerce Checkout (HPOS) Support</h3>
<p>Shoppers abandon carts immediately if checkout pages break or show 404 errors after switching languages. MultiBasa keeps every shopping screen seamless:</p>
<ul>
  <li><strong>Shop Catalog:</strong> Keeps product grids, category filters, and pagination working properly even on localized URLs such as <code>/en/shop/</code> or <code>/id/toko/</code>.</li>
  <li><strong>Cart &amp; Checkout:</strong> Order summaries, shipping labels, and thank-you screens stay cleanly matched to the buyer's chosen language.</li>
  <li><strong>My Account Endpoints:</strong> Orders, Addresses, Account Details, and Lost Password tabs open cleanly with zero 404 errors.</li>
  <li><strong>Modern WooCommerce (HPOS) Ready:</strong> Officially compatible with WooCommerce High-Performance Order Storage with zero warnings.</li>
</ul>

<h2 id="quick-store-steps">Quick Steps to Translate Your WooCommerce Store</h2>
<ol>
  <li>Go to <strong>MultiBasa &rarr; Themes &amp; Plugins</strong> and click <strong>Install Official Language Packs</strong> so built-in phrases like <em>Add to cart</em>, <em>Subtotal</em>, and <em>Place order</em> switch instantly without spending AI tokens.</li>
  <li>Open <strong>MultiBasa &rarr; Bulk Translate</strong>, select <strong>WooCommerce Products</strong> and <strong>Product Categories</strong>, and click <strong>Translate All</strong>.</li>
  <li>Open a product page in an incognito window, switch languages, and test adding an item to your cart to confirm the complete buying journey feels natural.</li>
</ol>
<blockquote>Using Elementor for product or landing pages? Read our <a href="/en/docs/elementor-zero-style-breakage">Elementor multilingual guide</a> next to see how your styling stays 100% intact.</blockquote>
HTML,
            ],

            'elementor-zero-breakage' => [
                'title' => 'How to Translate Elementor Pages Without Breaking Layouts or Styling',
                'slug' => 'elementor-zero-style-breakage',
                'excerpt' => 'Tired of shifted buttons, broken mobile spacing, or missing styles after translating Elementor pages? Learn why it happens and how MultiBasa keeps every layout spotless.',
                'author_role' => 'Design Guide',
                'image_alt' => 'How MultiBasa translates Elementor v3 and v4 pages without breaking layouts',
                'meta_title' => 'Translate Elementor Pages Without Breaking Layouts | MultiBasa',
                'meta_description' => 'See how MultiBasa translates Elementor Classic v3 and Elementor v4 pages while preserving your colors, spacing, responsive grids, and CSS intact.',
                'focus_keywords' => 'translate elementor without breaking layout, elementor multilingual plugin, elementor language switcher widget',
                'content_html' => <<<'HTML'
<p>If you design landing pages with Elementor, nothing is more frustrating than translating a page only to watch button padding vanish, fonts reset, or mobile columns collapse on the second language. Worse still, plugins that duplicate entire Elementor templates force you to repeat every design tweak across every language.</p>

<h2 id="why-layouts-stay-safe">Why Elementor Designs Stay 100% Intact in MultiBasa</h2>
<p>MultiBasa separates your visible wording from your Elementor layout settings. When you translate a page built with Elementor Classic v3 or the latest Elementor v4, MultiBasa extracts only human-readable text such as headings, paragraphs, button labels, icon lists, and tab titles.</p>
<h3 id="text-only-overlay">Copy Translates Without Touching CSS</h3>
<p>Your colors, typography, spacing, responsive breakpoints, animations, and custom CSS are never modified or duplicated. Whenever you update a design section in Elementor later, that updated layout automatically reflects across every language at once.</p>

<h2 id="elementor-switcher">Add the Language Switcher Directly Inside Elementor Headers</h2>
<h3 id="elementor-style-controls">Customize Switcher Styles Under the Native Style Tab</h3>
<p>You do not need shortcodes or custom CSS to place a language selector inside your Elementor header:</p>
<ol>
  <li>Open your Header template or page inside the <strong>Elementor</strong> editor.</li>
  <li>Search for <strong>MultiBasa</strong> in the Elementor widget panel.</li>
  <li>Drag the <strong>MultiBasa Language Switcher</strong> widget right beside your navigation menu or CTA button.</li>
  <li>Adjust dropdown or inline layout, fonts, colors, and spacing under Elementor's native <strong>Style</strong> tab, then click <strong>Publish</strong>.</li>
</ol>
<blockquote>Design tip: Some languages expand slightly longer than English. After translating key landing pages, preview them on mobile to make sure button labels fit cleanly on one line, and shorten any long phrase right inside MultiBasa's manual editor.</blockquote>
HTML,
            ],

            'gettext-theme-plugin' => [
                'title' => 'How to Translate Theme Buttons, "Add to Cart", and Built-In WordPress Labels',
                'slug' => 'gettext-themes-plugins-l10n',
                'excerpt' => 'Your pages are already translated, yet "Read More", "Leave a Reply", or month names still appear in the original language? Fix them in 1 click inside WordPress.',
                'author_role' => 'Product Guide',
                'image_alt' => 'Translate WordPress theme buttons, navigation text, and plugin labels automatically',
                'meta_title' => 'Translate WordPress Theme Buttons & Plugin Labels | MultiBasa',
                'meta_description' => 'Fix untranslated Read More, Add to Cart, and WordPress theme strings in 1 click without extra tools and keep translations safe across updates.',
                'focus_keywords' => 'translate wordpress theme strings, translate add to cart button woocommerce, wordpress plugin translation guide',
                'content_html' => <<<'HTML'
<p>Have you ever switched a WordPress site to another language and noticed leftover labels like <em>"Read More"</em>, <em>"Search results for"</em>, <em>"Leave a Reply"</em>, or untranslated dates? Those interface phrases live inside your WordPress theme and plugins rather than inside your posts or pages.</p>

<h2 id="official-packs">Step 1: Install Official Language Packs in One Click</h2>
<p>There is no reason to spend AI credits translating standard phrases from WordPress, WooCommerce, Elementor, Astra, or Blocksy. Open <strong>MultiBasa &rarr; Themes &amp; Plugins</strong> and click <strong>Install Official Language Packs</strong>. MultiBasa automatically downloads official community translations from WordPress.org for every active language on your site.</p>

<h2 id="custom-theme-scan">Step 2: Scan &amp; Translate Custom Theme or Plugin Text</h2>
<h3 id="scan-without-pot">Automatic String Scanning Without .pot Files</h3>
<p>For custom agency themes or niche plugins that do not include an official translation pack:</p>
<ol>
  <li>Pick the theme or plugin from the list inside <strong>MultiBasa &rarr; Themes &amp; Plugins</strong>.</li>
  <li>MultiBasa scans all translatable phrases automatically, even if the theme author did not bundle a <code>.pot</code> template file.</li>
  <li>Click <strong>Translate with AI</strong> or edit specific button labels manually, then click <strong>Save</strong>.</li>
</ol>

<h2 id="update-safe">Your Translations Survive Every Theme &amp; Plugin Update</h2>
<p>All theme and plugin translations are saved in MultiBasa's isolated folder (<code>wp-content/languages/multibasa/</code>) using fast WordPress 6.5+ translation files. Whenever you update your theme or WooCommerce, your custom wording stays completely safe.</p>
HTML,
            ],

            'performance-token-shielding' => [
                'title' => 'Keep Your Multilingual WordPress Site Fast on Shared Hosting & High on PageSpeed',
                'slug' => 'performance-token-shielding-cache',
                'excerpt' => 'Worried that adding extra languages will slow down WordPress? See how MultiBasa local storage preserves fast load times and pairs seamlessly with your caching plugin.',
                'author_role' => 'Performance Guide',
                'image_alt' => 'Keep multilingual WordPress websites fast with local storage and page caching',
                'meta_title' => 'Keep Multilingual WordPress Fast on Shared Hosting | MultiBasa',
                'meta_description' => 'Learn why MultiBasa keeps multilingual WordPress sites fast on standard shared hosting with zero text flicker and full LiteSpeed Cache and WP Rocket compatibility.',
                'focus_keywords' => 'fast multilingual wordpress plugin, wordpress multilingual speed optimization, core web vitals multilingual site',
                'content_html' => <<<'HTML'
<p>Speed is one of the first concerns site owners raise before adding extra languages. Slow pages frustrate mobile visitors and hurt Google rankings. Fortunately, running 2, 5, or 10 languages with MultiBasa keeps your site just as snappy as a single-language WordPress install.</p>

<h2 id="local-speed">Why MultiBasa Keeps Page Loads Fast</h2>
<p>Many cloud or widget-based translators load external JavaScript that swaps text in the browser after the page renders. Visitors briefly see the original language flicker before switching, which hurts Core Web Vitals and makes the site feel sluggish.</p>
<h3 id="zero-repeat-ai-calls">Local Storage Without Repeated AI Calls</h3>
<p>MultiBasa calls your AI provider <strong>only once</strong> when you trigger translation inside WP Admin. The finished translation is saved locally inside your WordPress database. Whenever visitors open <code>/en/</code> or <code>/ja/</code>, your server delivers the translated page immediately with zero external AI calls.</p>

<h2 id="protect-shortcodes-brands">Automatic Protection for Shortcodes, Links &amp; Brand Terms</h2>
<p>Before sending sentences to AI, MultiBasa automatically protects buttons, internal links, WordPress shortcodes (like contact forms or galleries), and terms registered in your <strong>Glossary</strong>. Beyond protecting your layout, this also lowers AI costs because only readable human sentences are translated.</p>

<h2 id="caching-tips">Best Practices with WordPress Caching Plugins</h2>
<ul>
  <li><strong>LiteSpeed Cache, WP Rocket, or W3 Total Cache:</strong> Because every language lives on its own folder URL (<code>/en/</code>, <code>/ja/</code>, <code>/ar/</code>), page caching plugins automatically cache each language cleanly with zero cross-language mixups.</li>
  <li><strong>Clear Page Cache After Bulk Runs:</strong> After translating a large batch of pages or products, run <em>Purge All Cache</em> once so visitors immediately see the newest cached pages.</li>
  <li><strong>Use Official Language Packs First:</strong> For built-in WordPress and WooCommerce labels, install <a href="/en/docs/gettext-themes-plugins-l10n">official 1-click language packs</a> so they load via WordPress 6.5+ fast translation catalogs.</li>
</ul>
HTML,
            ],
        ];

        foreach ($guides as $idSlug => $data) {
            $guide = Guide::query()->where('slug', $idSlug)->first();
            if (! $guide) {
                continue;
            }

            GuideTranslation::query()->updateOrCreate(
                ['guide_id' => $guide->id, 'locale' => 'en'],
                [
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'excerpt' => $data['excerpt'],
                    'content_html' => $data['content_html'],
                    'author_role' => $data['author_role'],
                    'image_alt' => $data['image_alt'],
                    'meta_title' => $data['meta_title'],
                    'meta_description' => $data['meta_description'],
                    'focus_keywords' => $data['focus_keywords'],
                    'og_title' => $data['meta_title'],
                    'og_description' => $data['meta_description'],
                ]
            );
        }
    }
}
