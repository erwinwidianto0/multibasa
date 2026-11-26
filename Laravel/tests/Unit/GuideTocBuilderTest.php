<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GuideTocBuilder;
use PHPUnit\Framework\TestCase;

class GuideTocBuilderTest extends TestCase
{
    public function test_injects_deterministic_ids_and_normalizes_h3_only_hierarchy(): void
    {
        $html = '<h3>Langkah 1: Mengunggah Plugin</h3><p>Paragraf pembuka.</p>'
            . '<h3>Langkah 2: Setup Wizard 5 Menit</h3><p>Isi setup.</p>'
            . '<h3>Langkah 3: Auto Translate</h3><p>Penutup.</p>';

        $result = GuideTocBuilder::process($html);

        $this->assertCount(3, $result['items']);
        $this->assertSame([
            'id' => 'langkah-1-mengunggah-plugin',
            'text' => 'Langkah 1: Mengunggah Plugin',
            'level' => 3,
            'depth' => 0,
        ], $result['items'][0]);
        $this->assertSame(0, $result['items'][1]['depth']);
        $this->assertSame(0, $result['items'][2]['depth']);

        $this->assertStringContainsString('<h3 id="langkah-1-mengunggah-plugin">', $result['html']);
        $this->assertStringContainsString('<h3 id="langkah-2-setup-wizard-5-menit">', $result['html']);
        $this->assertStringContainsString('<h3 id="langkah-3-auto-translate">', $result['html']);
    }

    public function test_builds_nested_depths_deduplicates_collisions_and_skips_empty_headings(): void
    {
        $html = '<h2>Konfigurasi</h2><h2>   </h2>'
            . '<h3>Konfigurasi</h3><h4>Detail Lanjutan</h4>'
            . '<h2>Konfigurasi</h2>';

        $result = GuideTocBuilder::process($html);

        $this->assertCount(4, $result['items']);
        $this->assertSame('konfigurasi', $result['items'][0]['id']);
        $this->assertSame(0, $result['items'][0]['depth']);

        $this->assertSame('konfigurasi-2', $result['items'][1]['id']);
        $this->assertSame(1, $result['items'][1]['depth']);

        $this->assertSame('detail-lanjutan', $result['items'][2]['id']);
        $this->assertSame(2, $result['items'][2]['depth']);

        $this->assertSame('konfigurasi-3', $result['items'][3]['id']);
        $this->assertSame(0, $result['items'][3]['depth']);
    }

    public function test_returns_empty_items_and_preserves_html_when_no_headings_exist(): void
    {
        $html = '<p>Teks biasa tanpa heading.</p><blockquote><p>Kutipan tetap utuh.</p></blockquote>';
        $result = GuideTocBuilder::process($html);

        $this->assertSame([], $result['items']);
        $this->assertSame($html, $result['html']);
    }
}
