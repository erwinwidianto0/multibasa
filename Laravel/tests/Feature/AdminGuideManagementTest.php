<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\GuideHtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGuideManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@multibasa.com',
            'is_admin' => true,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Pelanggan Biasa',
            'email' => 'customer@example.com',
            'is_admin' => false,
        ]);
    }

    public function test_guest_and_non_admin_cannot_access_guides_cms(): void
    {
        $this->get(route('admin.guides.index'))->assertRedirect(route('login'));
        $this->get(route('admin.guides.create'))->assertRedirect(route('login'));
        $this->get(route('admin.guides.categories'))->assertRedirect(route('login'));

        $this->actingAs($this->customer)
            ->get(route('admin.guides.index'))
            ->assertForbidden();

        $this->actingAs($this->customer)
            ->post(route('admin.guides.store'), [
                'title' => 'Unauthorized',
                'excerpt' => 'Should fail',
                'content_html' => '<p>Body</p>',
                'status' => 'published',
            ])
            ->assertForbidden();
    }

    public function test_auto_bootstrap_seeds_once_and_does_not_resurrect_deleted_guides(): void
    {
        $this->assertSame(0, Guide::query()->count());

        // First visit to /docs auto-seeds 5 categories & 7 default guides
        $this->get(lroute('docs', [], 'id'))
            ->assertOk()
            ->assertSee('Panduan cepat 3 langkah')
            ->assertSee('Cara mendapatkan API key gratis');

        $this->assertSame(5, GuideCategory::query()->count());
        $this->assertSame(7, Guide::query()->count());
        $this->assertSame('1', SiteSetting::get(Guide::SEED_FLAG_KEY));

        // If Admin permanently deletes all guides, visiting /docs must NOT resurrect them
        Guide::withTrashed()->forceDelete();
        $this->assertSame(0, Guide::withTrashed()->count());

        $this->get(route('docs'))->assertOk();
        $this->assertSame(0, Guide::withTrashed()->count());
    }

    public function test_admin_can_view_guides_index_with_filters_and_search(): void
    {
        $this->actingAs($this->admin)
            ->get(lroute('admin.guides.index', [], 'id'))
            ->assertOk()
            ->assertSee('Panduan dan dokumentasi')
            ->assertSee('Panduan cepat 3 langkah');

        $this->actingAs($this->admin)
            ->get(lroute('admin.guides.index', ['search' => 'WooCommerce'], 'id'))
            ->assertOk()
            ->assertSee('Cara Membuat Toko Online WooCommerce Multibahasa Tanpa Menggandakan Stok Produk')
            ->assertDontSee('Cara Menerjemahkan Teks Tema');

        $this->actingAs($this->admin)
            ->get(lroute('admin.guides.index', ['status' => 'draft'], 'id'))
            ->assertOk()
            ->assertSee('Belum ada panduan di sini');
    }

    public function test_admin_can_create_guide_with_auto_slug_read_time_and_html_sanitization(): void
    {
        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');
        $cat = GuideCategory::query()->create([
            'name' => 'Integrasi API',
            'slug' => 'integrasi-api',
            'color' => 'sky',
            'sort_order' => 1,
        ]);

        $dirtyHtml = '<h2>Langkah Awal</h2><p>Gunakan <a href="https://multibasa.com" target="_blank" onclick="alert(1)">tautan aman</a> dan <a href="javascript:alert(2)">tautan jahat</a>.</p><script>alert("xss")</script><iframe src="https://evil.test"></iframe>';

        $response = $this->actingAs($this->admin)->post(route('admin.guides.store'), [
            'title' => 'Panduan Integrasi REST API MultiBasa',
            'guide_category_id' => $cat->id,
            'excerpt' => 'Langkah cepat menghubungkan endpoint REST API MultiBasa ke aplikasi Anda.',
            'content_html' => $dirtyHtml,
            'author_name' => 'Erwin Widianto',
            'author_role' => 'Founder',
            'status' => 'published',
            'submit_action' => 'publish',
            'is_featured' => '1',
            'meta_title' => 'REST API MultiBasa',
            'meta_description' => 'Dokumentasi resmi endpoint REST API MultiBasa.',
        ]);

        $guide = Guide::query()->where('slug', 'panduan-integrasi-rest-api-multibasa')->first();
        $this->assertNotNull($guide);

        $response->assertRedirect(route('admin.guides.edit', $guide));

        $this->assertSame(Guide::STATUS_PUBLISHED, $guide->status);
        $this->assertTrue($guide->is_featured);
        $this->assertNotNull($guide->published_at);
        $this->assertGreaterThanOrEqual(1, $guide->read_time);

        // Verify XSS payloads stripped while safe editorial tags preserved
        $this->assertStringContainsString('<h2>Langkah Awal</h2>', $guide->content_html);
        $this->assertStringContainsString('href="https://multibasa.com"', $guide->content_html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $guide->content_html);
        $this->assertStringNotContainsString('<script', $guide->content_html);
        $this->assertStringNotContainsString('<iframe', $guide->content_html);
        $this->assertStringNotContainsString('onclick', $guide->content_html);
        $this->assertStringNotContainsString('javascript:', $guide->content_html);
    }

    public function test_html_sanitizer_strips_malicious_vectors_and_preserves_callout(): void
    {
        $sanitizer = new GuideHtmlSanitizer();

        $input = '<div class="arc-blog-reader-callout evil-class" onmouseover="hack()"><strong>Kiat:</strong> Aman</div><img src="https://example.com/a.png" onerror="alert(1)" alt="ok"><svg onload="alert(2)"></svg>';
        $clean = $sanitizer->sanitize($input);

        $this->assertStringContainsString('class="arc-blog-reader-callout"', $clean);
        $this->assertStringNotContainsString('evil-class', $clean);
        $this->assertStringNotContainsString('onmouseover', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringContainsString('alt="ok"', $clean);
    }

    public function test_html_sanitizer_preserves_wordpress_blocks_and_guards_iframes(): void
    {
        $sanitizer = new GuideHtmlSanitizer();

        $input = '
            <figure class="arc-image-block" data-align="center">
                <img src="https://multibasa.com/media/guides/sample.webp" alt="Foto Contoh" width="800" height="450" loading="lazy">
                <figcaption class="arc-image-caption">Keterangan gambar contoh</figcaption>
            </figure>
            <details class="arc-accordion-block" open>
                <summary class="arc-accordion-summary">Bagaimana cara kerja lisensi?</summary>
                <div class="arc-accordion-content"><p>Lisensi aktif selamanya untuk paket Agency.</p></div>
            </details>
            <div class="arc-table-wrapper">
                <table class="arc-table">
                    <thead><tr><th scope="col">Fitur</th><th scope="col">Free</th><th scope="col">Pro</th></tr></thead>
                    <tbody><tr><td>Target Bahasa</td><td>1 Bahasa</td><td>Tak Terbatas</td></tr></tbody>
                </table>
            </div>
            <figure class="arc-embed-block" data-embed-type="youtube">
                <div class="arc-embed-responsive">
                    <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Demo Video" allowfullscreen></iframe>
                </div>
            </figure>
            <figure class="arc-embed-block">
                <iframe src="https://malicious-phishing.com/embed" title="Evil"></iframe>
            </figure>
            <div class="arc-btn-group" data-align="center">
                <a href="https://multibasa.com/checkout" class="arc-btn-primary" target="_blank">Beli Lisensi Sekarang</a>
            </div>
            <div class="arc-alert arc-alert-warning">
                <p>Catatan penting: simpan kunci lisensi Anda dengan aman.</p>
            </div>
            <div class="arc-columns-block arc-columns-2">
                <div class="arc-column"><p>Kolom Kiri</p></div>
                <div class="arc-column"><p>Kolom Kanan</p></div>
            </div>
            <blockquote class="arc-quote-block">
                <p>MultiBasa menghemat 95% biaya penerjemahan web.</p>
                <cite>— Founder Sasana Digital</cite>
            </blockquote>
            <ul class="arc-checklist-block">
                <li class="arc-checklist-item" data-checked="true"><span class="arc-checklist-mark"></span><span class="arc-checklist-text">Instal plugin</span></li>
                <li class="arc-checklist-item" data-checked="false"><span class="arc-checklist-mark"></span><span class="arc-checklist-text">Aktivasi lisensi</span></li>
            </ul>
            <div class="arc-spacer-block" data-height="32"></div>
        ';

        $clean = $sanitizer->sanitize($input);

        // Verify valid blocks are preserved
        $this->assertStringContainsString('class="arc-image-block"', $clean);
        $this->assertStringContainsString('data-align="center"', $clean);
        $this->assertStringContainsString('src="https://multibasa.com/media/guides/sample.webp"', $clean);
        $this->assertStringContainsString('<details class="arc-accordion-block" open>', $clean);
        $this->assertStringContainsString('<summary class="arc-accordion-summary">', $clean);
        $this->assertStringContainsString('class="arc-table-wrapper"', $clean);
        $this->assertStringContainsString('<th scope="col">Fitur</th>', $clean);
        $this->assertStringContainsString('https://www.youtube.com/embed/dQw4w9WgXcQ', $clean);
        $this->assertStringContainsString('sandbox="allow-scripts allow-same-origin allow-presentation"', $clean);
        $this->assertStringContainsString('class="arc-btn-primary"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('class="arc-alert arc-alert-warning"', $clean);
        $this->assertStringContainsString('class="arc-columns-block arc-columns-2"', $clean);
        $this->assertStringContainsString('class="arc-quote-block"', $clean);
        $this->assertStringContainsString('<cite>', $clean);
        $this->assertStringContainsString('data-checked="true"', $clean);
        $this->assertStringContainsString('class="arc-checklist-mark"', $clean);
        $this->assertStringContainsString('class="arc-checklist-text"', $clean);
        $this->assertStringContainsString('data-height="32"', $clean);

        // Verify malicious iframe is stripped
        $this->assertStringNotContainsString('malicious-phishing.com', $clean);
    }

    public function test_admin_can_update_duplicate_toggle_and_trash_restore_force_delete_guide(): void
    {
        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');
        $guide = Guide::query()->create([
            'title' => 'Artikel Uji Awal',
            'slug' => 'artikel-uji-awal',
            'excerpt' => 'Ringkasan awal.',
            'content_html' => '<p>Isi awal.</p>',
            'status' => Guide::STATUS_DRAFT,
            'is_featured' => false,
        ]);

        // Update
        $this->actingAs($this->admin)
            ->put(route('admin.guides.update', $guide), [
                'title' => 'Artikel Uji Diperbarui',
                'slug' => 'artikel-uji-custom',
                'excerpt' => 'Ringkasan baru.',
                'content_html' => '<p>Konten baru.</p>',
                'status' => 'published',
                'submit_action' => 'publish',
            ])
            ->assertRedirect(route('admin.guides.edit', $guide));

        $guide->refresh();
        $this->assertSame('Artikel Uji Diperbarui', $guide->title);
        $this->assertSame('artikel-uji-custom', $guide->slug);
        $this->assertSame(Guide::STATUS_PUBLISHED, $guide->status);

        // Update with submit_action=update must respect Status dropdown (unpublish back to draft)
        $this->actingAs($this->admin)
            ->put(route('admin.guides.update', $guide), [
                'title' => 'Artikel Uji Diperbarui',
                'slug' => 'artikel-uji-custom',
                'excerpt' => 'Ringkasan baru.',
                'content_html' => '<p>Konten baru.</p>',
                'status' => 'draft',
                'submit_action' => 'update',
            ])
            ->assertRedirect(route('admin.guides.edit', $guide));

        $this->assertSame(Guide::STATUS_DRAFT, $guide->fresh()->status);

        // Toggle featured via AJAX JSON (Arc Switch)
        $this->actingAs($this->admin)
            ->postJson(route('admin.guides.toggle-featured', $guide))
            ->assertOk()
            ->assertJson(['ok' => true, 'is_featured' => true]);

        $this->assertTrue($guide->fresh()->is_featured);

        // Duplicate as draft
        $this->actingAs($this->admin)
            ->post(route('admin.guides.duplicate', $guide))
            ->assertRedirect();

        $clone = Guide::query()->where('id', '!=', $guide->id)->first();
        $this->assertNotNull($clone);
        $this->assertSame(Guide::STATUS_DRAFT, $clone->status);
        $this->assertFalse($clone->is_featured);

        // Soft delete -> Trash
        $this->actingAs($this->admin)
            ->delete(route('admin.guides.destroy', $guide))
            ->assertRedirect(route('admin.guides.index'));

        $this->assertSoftDeleted('guides', ['id' => $guide->id]);

        // Restore from Trash
        $this->actingAs($this->admin)
            ->post(route('admin.guides.restore', $guide->id))
            ->assertRedirect(route('admin.guides.index', ['status' => 'trashed']));

        $this->assertDatabaseHas('guides', ['id' => $guide->id, 'deleted_at' => null]);

        // Trash again and Force Delete permanently
        $guide->delete();
        $this->actingAs($this->admin)
            ->delete(route('admin.guides.force-delete', $guide->id))
            ->assertRedirect(route('admin.guides.index', ['status' => 'trashed']));

        $this->assertDatabaseMissing('guides', ['id' => $guide->id]);
    }

    public function test_admin_can_execute_bulk_actions(): void
    {
        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');
        $g1 = Guide::query()->create([
            'title' => 'Bulk Satu',
            'slug' => 'bulk-satu',
            'excerpt' => 'Ex 1',
            'content_html' => '<p>1</p>',
            'status' => Guide::STATUS_DRAFT,
        ]);
        $g2 = Guide::query()->create([
            'title' => 'Bulk Dua',
            'slug' => 'bulk-dua',
            'excerpt' => 'Ex 2',
            'content_html' => '<p>2</p>',
            'status' => Guide::STATUS_DRAFT,
        ]);

        // Bulk publish
        $this->actingAs($this->admin)
            ->post(route('admin.guides.bulk'), [
                'action' => 'publish',
                'ids' => [$g1->id, $g2->id],
            ])
            ->assertRedirect();

        $this->assertSame(Guide::STATUS_PUBLISHED, $g1->fresh()->status);
        $this->assertSame(Guide::STATUS_PUBLISHED, $g2->fresh()->status);

        // Bulk trash
        $this->actingAs($this->admin)
            ->post(route('admin.guides.bulk'), [
                'action' => 'trash',
                'ids' => [$g1->id, $g2->id],
            ])
            ->assertRedirect();

        $this->assertSoftDeleted('guides', ['id' => $g1->id]);
        $this->assertSoftDeleted('guides', ['id' => $g2->id]);

        // Bulk restore
        $this->actingAs($this->admin)
            ->post(route('admin.guides.bulk'), [
                'action' => 'restore',
                'ids' => [$g1->id],
            ])
            ->assertRedirect();

        $this->assertNull($g1->fresh()->deleted_at);
        $this->assertSoftDeleted('guides', ['id' => $g2->id]);
    }

    public function test_cover_image_upload_accepts_raster_and_rejects_svg_xss(): void
    {
        Storage::fake('guide_media');

        // Reject SVG upload (XSS protection)
        $svgFile = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($this->admin)
            ->postJson(route('admin.guides.upload-image'), ['image' => $svgFile])
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');

        // Accept valid PNG image
        $pngFile = UploadedFile::fake()->image('cover.png', 1200, 675);

        $uploadRes = $this->actingAs($this->admin)
            ->postJson(route('admin.guides.upload-image'), ['image' => $pngFile])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $filename = (string) $uploadRes->json('filename');
        Storage::disk('guide_media')->assertExists($filename);

        // Public media route serves uploaded image safely with nosniff
        $mediaRes = $this->get(route('media.guides', ['filename' => $filename]));
        $mediaRes->assertOk();
        $this->assertSame('nosniff', $mediaRes->headers->get('X-Content-Type-Options'));
        $this->assertSame('image/png', $mediaRes->headers->get('Content-Type'));
    }

    public function test_admin_can_manage_categories_and_rename_stays_linked(): void
    {
        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');

        // Create category
        $this->actingAs($this->admin)
            ->post(route('admin.guides.categories.store'), [
                'name' => 'Keamanan Server',
                'color' => 'violet',
                'sort_order' => 10,
                'description' => 'Panduan hardening server.',
            ])
            ->assertRedirect(route('admin.guides.categories'));

        $category = GuideCategory::query()->where('slug', 'keamanan-server')->firstOrFail();

        $guide = Guide::query()->create([
            'guide_category_id' => $category->id,
            'title' => 'Hardening Nginx MultiBasa',
            'slug' => 'hardening-nginx-multibasa',
            'excerpt' => 'Ringkasan hardening.',
            'content_html' => '<p>Konten hardening.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        // Rename category — guide stays linked via foreign key!
        $this->actingAs($this->admin)
            ->put(route('admin.guides.categories.update', $category), [
                'name' => 'Keamanan & Hosting',
                'slug' => 'keamanan-hosting',
                'color' => 'sky',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('admin.guides.categories'));

        $this->assertSame('Keamanan & Hosting', $guide->fresh()->category?->name);

        // Delete category — guide survives with guide_category_id = null
        $this->actingAs($this->admin)
            ->delete(route('admin.guides.categories.destroy', $category))
            ->assertRedirect(route('admin.guides.categories'));

        $this->assertDatabaseHas('guides', ['id' => $guide->id, 'guide_category_id' => null]);
    }

    public function test_public_docs_hides_drafts_renders_permalink_seo_and_allows_admin_preview(): void
    {
        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');

        $published = Guide::query()->create([
            'title' => 'Panduan Publik Terbit',
            'slug' => 'panduan-publik-terbit',
            'excerpt' => 'Ringkasan publik untuk SEO.',
            'content_html' => '<p>Isi publik.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'meta_title' => 'Judul SEO Kustom Panduan',
            'meta_description' => 'Deskripsi SEO kustom yang akurat.',
            'published_at' => now(),
        ]);

        $draft = Guide::query()->create([
            'title' => 'Rahasia Draf Belum Terbit',
            'slug' => 'rahasia-draf-belum-terbit',
            'excerpt' => 'Belum boleh tampil publik.',
            'content_html' => '<p>Isi draf rahasia.</p>',
            'status' => Guide::STATUS_DRAFT,
        ]);

        // Index shows published only
        $this->get(lroute('docs', [], 'id'))
            ->assertOk()
            ->assertSee('Panduan Publik Terbit')
            ->assertDontSee('Rahasia Draf Belum Terbit');

        // Published permalink renders SEO meta & JSON-LD TechArticle
        $this->get(lroute('docs.show', ['slug' => $published->slug], 'id'))
            ->assertOk()
            ->assertSee('Judul SEO Kustom Panduan: MultiBasa', false)
            ->assertSee('Deskripsi SEO kustom yang akurat.', false)
            ->assertSee('TechArticle', false)
            ->assertSee('data-active-slug="panduan-publik-terbit"', false);

        // Guest & regular customer get 404 on draft (even with ?preview=1)
        $this->get(lroute('docs.show', ['slug' => $draft->slug], 'id'))->assertNotFound();
        $this->get(lroute('docs.show', ['slug' => $draft->slug, 'preview' => 1], 'id'))->assertNotFound();
        $this->actingAs($this->customer)
            ->get(lroute('docs.show', ['slug' => $draft->slug, 'preview' => 1], 'id'))
            ->assertNotFound();

        // Admin can preview draft on real storefront
        $this->actingAs($this->admin)
            ->get(lroute('docs.show', ['slug' => $draft->slug, 'preview' => 1], 'id'))
            ->assertOk()
            ->assertSee('Pratinjau draf')
            ->assertSee('Rahasia Draf Belum Terbit')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
