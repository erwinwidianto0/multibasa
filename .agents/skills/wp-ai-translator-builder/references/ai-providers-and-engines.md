# BYOK AI Providers, Tokenizer & Queue Engine

## 1. Provider Contract (`ProviderInterface.php`)

Every AI/MT adapter must implement a unified contract so adding new models or providers requires zero changes to core logic:

```php
interface ProviderInterface {
    public function get_id(): string;
    public function get_label(): string;

    /**
     * Translate an associative array of [key => text] in a single batched request.
     * Returns [key => translated_text].
     */
    public function translate_batch(
        array $items,
        string $source_locale,
        string $target_locale,
        array $context = [] // ['tone' => '...', 'glossary' => [...], 'domain' => 'ecommerce']
    ): array;

    /**
     * Lightweight API connectivity check for the Admin "Test Connection" button.
     */
    public function test_connection(): array; // ['ok' => bool, 'message' => string]
}
```

### Supported Adapters (All BYOK = Rp 0 Author Cost)
1. **Google Gemini (`GeminiAdapter`):**
   - Uses `wp_remote_post()` against Gemini REST API (`generateContent`) with `responseMimeType: "application/json"` to guarantee structured key-value JSON output.
   - Supports model selection (e.g., `gemini-2.5-flash` for speed/free tier, `gemini-2.5-pro` for nuanced copy).
2. **DeepL (`DeepLAdapter`):**
   - Auto-detects Free (`api-free.deepl.com`) vs Pro (`api.deepl.com`) based on `:fx` suffix in the user's API key.
   - Uses `tag_handling=html` and `ignore_tags=x-shield` for clean HTML preservation.
3. **OpenAI & Compatible (`OpenAICompatibleAdapter`):**
   - Supports configurable Base URL (`https://api.openai.com/v1`, OpenRouter, Groq, local Ollama) + model name + `response_format: { type: "json_object" }`.
4. **LibreTranslate (`LibreTranslateAdapter`):**
   - Optional adapter for users running their own self-hosted LibreTranslate instance.

---

## 2. Markup & Placeholder Shield (`HtmlTokenizer.php`)

Sending raw HTML or Gutenberg/Elementor markup to an LLM risks broken tags, altered CSS classes, or corrupted shortcodes. Implement a deterministic **Shield → Translate → Restore** pipeline:

### What Must Be Shielded Before Translation
1. **Shortcodes:** `[gallery ids="1,2"]`, `[contact-form-7 id="12"]` → replaced with `[[SC_0]]`, `[[SC_1]]`.
2. **Gutenberg Block Comments:** `<!-- wp:paragraph {"align":"center"} -->` → never sent to AI.
3. **`printf` / Gettext Placeholders:** `%s`, `%d`, `%1$s`, `%2$.2f`, `{name}`, `{{count}}` → replaced with `[[PH_0]]`.
4. **URLs & Email Addresses:** `https://...`, `mailto:...` → replaced with `[[URL_0]]`.
5. **Non-translatable HTML Blocks:** `<script>`, `<style>`, `<code>`, `<pre>`, `<svg>` → completely extracted and restored untouched.
6. **Locked Glossary Terms:** Terms marked `lock_term = 1` (e.g., brand names like "Nusantara Coffee") → shielded or explicitly locked in prompt.

### Text Extraction Strategy
- For HTML content, parse with PHP `DOMDocument` (UTF-8 safe wrapper using `mb_encode_numericentity` or `<?xml encoding="utf-8" ?>`), extract only visible text nodes and translatable attributes (`alt`, `title`, `placeholder`, `aria-label`), batch them into chunks of **2,000–3,500 characters**, translate, and write back into the DOM nodes.
- Validate after translation that every `[[SC_n]]`, `[[PH_n]]`, and `[[URL_n]]` token exists in the returned string; if any token was dropped by the AI, retry once with a stricter repair prompt or fall back to source text and log a warning.

---

## 3. Prompt Engineering (`PromptBuilder.php`)

For LLM providers (Gemini / OpenAI-compatible), use a strict, deterministic system prompt:

- Specify exact source and target languages (including regional nuance, e.g., `id_ID` = natural, modern Indonesian, avoiding stiff literal translation).
- Inject user-selected **Brand Voice / Tone** (e.g., *Formal Business*, *Friendly UMKM / Casual*, *Academic*, *Tourism/Hospitality*).
- Inject matched **Glossary pairs** (`"Add to cart" => "Tambah ke Keranjang"`).
- Instruct the model:
  1. Return **ONLY valid JSON** mapping the exact input keys to translated strings.
  2. **NEVER** modify, translate, or remove placeholder tokens like `[[PH_0]]`, `[[SC_0]]`, `[[URL_0]]`.
  3. Preserve line breaks and punctuation style.

---

## 4. Asynchronous Queue & Rate-Limit Resilience (`QueueWorker.php`)

Bulk-translating 500 WooCommerce products or 3,000 `.po` strings will time out if executed synchronously in one HTTP request.

1. **Batching:** Split jobs into small batches (e.g., 5 posts or 40 strings per tick) so each PHP execution finishes in `< 15 seconds`.
2. **Scheduler:**
   - If WooCommerce / Action Scheduler (`as_schedule_single_action`) is active, use it automatically.
   - Otherwise, use WP-Cron (`wp_schedule_single_event`) + an Admin UI AJAX heartbeat fallback so bulk translation still runs smoothly on local XAMPP/shared hosting where WP-Cron may be disabled.
3. **Rate-Limit Handling (HTTP 429 / 503):**
   - Parse `Retry-After` header if present, or apply exponential backoff (`5s -> 15s -> 45s`, max 3 retries).
   - Never lose already-translated chunks: commit each completed batch to `{prefix}_translations` immediately.
4. **Pause / Resume / Cancel:**
   - Every job row in `{prefix}_jobs` tracks `status` (`queued`, `running`, `paused`, `completed`, `failed`, `cancelled`). Workers check `status` before each batch.
