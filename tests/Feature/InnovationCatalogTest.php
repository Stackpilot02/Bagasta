<?php

namespace Tests\Feature;

use App\Domain\Innovation\Models\Innovation;
use App\Domain\Innovation\Support\InnovationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InnovationCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_inovasi_dapat_disimpan_dengan_kategori_yang_valid(): void
    {
        foreach (array_keys(InnovationCatalog::categories()) as $category) {
            $innovation = Innovation::create([
                'category' => $category,
                'title' => 'Inovasi '.$category,
                'description' => 'Deskripsi singkat.',
                'url' => 'https://example.go.id/inovasi/'.$category,
                'icon' => 'rocket-launch',
                'accent' => 'blue',
                'sort_order' => 1,
                'is_active' => true,
            ]);

            $this->assertTrue($innovation->exists);
            $this->assertSame($category, $innovation->fresh()->category);
            $this->assertTrue($innovation->fresh()->is_active);
        }

        $this->assertDatabaseCount('innovations', count(InnovationCatalog::categories()));
    }

    public function test_katalog_menyediakan_tiga_kategori_tetap(): void
    {
        $this->assertSame(
            ['internal', 'external', 'pusat'],
            array_keys(InnovationCatalog::categories()),
        );

        $this->assertSame('Inovasi Internal', InnovationCatalog::categories()['internal']);
        $this->assertSame('Inovasi Eksternal', InnovationCatalog::categories()['external']);
        $this->assertSame('Inovasi Pusat', InnovationCatalog::categories()['pusat']);
    }

    public function test_katalog_menyediakan_whitelist_ikon_dan_aksen(): void
    {
        $this->assertNotEmpty(InnovationCatalog::icons());
        $this->assertNotEmpty(InnovationCatalog::accents());

        foreach (array_keys(InnovationCatalog::icons()) as $icon) {
            $this->assertTrue(InnovationCatalog::isValidIcon($icon), "Ikon {$icon} seharusnya valid.");
        }

        foreach (array_keys(InnovationCatalog::accents()) as $accent) {
            $this->assertTrue(InnovationCatalog::isValidAccent($accent), "Aksen {$accent} seharusnya valid.");
        }
    }

    public function test_nilai_di_luar_whitelist_ditolak(): void
    {
        $this->assertFalse(InnovationCatalog::isValidCategory('luar'));
        $this->assertFalse(InnovationCatalog::isValidIcon('ikon-tidak-dikenal'));
        $this->assertFalse(InnovationCatalog::isValidAccent('warna-tidak-dikenal'));
    }

    public function test_aksen_menghasilkan_class_css_yang_aman(): void
    {
        foreach (array_keys(InnovationCatalog::accents()) as $accent) {
            $classes = InnovationCatalog::accentClasses($accent);

            $this->assertArrayHasKey('bar', $classes);
            $this->assertArrayHasKey('icon', $classes);
            $this->assertNotSame('', trim($classes['bar']));
            $this->assertNotSame('', trim($classes['icon']));
        }
    }
}
