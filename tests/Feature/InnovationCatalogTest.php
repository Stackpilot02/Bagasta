<?php

namespace Tests\Feature;

use App\Domain\Innovation\Models\Innovation;
use App\Domain\Innovation\Support\InnovationCatalog;
use App\Livewire\Portal\Generator\InnovationIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class InnovationCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('generator.use', 'web');
        Permission::findOrCreate('generator.manage', 'web');

        $this->user = User::factory()->create(['username' => 'pegawai_inovasi']);
        $this->user->givePermissionTo('generator.use');

        $this->manager = User::factory()->create(['username' => 'pengelola_inovasi']);
        $this->manager->givePermissionTo(['generator.use', 'generator.manage']);
    }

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

    public function test_pengguna_hanya_melihat_kartu_aktif_dari_tab_yang_dipilih(): void
    {
        Innovation::create($this->innovationData('Aktif Internal', 'internal'));
        Innovation::create($this->innovationData('Nonaktif Internal', 'internal', ['is_active' => false]));
        Innovation::create($this->innovationData('Aktif Pusat', 'pusat'));

        Livewire::actingAs($this->user)
            ->test(InnovationIndex::class)
            ->assertSee('Aktif Internal')
            ->assertDontSee('Nonaktif Internal')
            ->assertDontSee('Aktif Pusat')
            ->set('activeTab', 'pusat')
            ->assertSee('Aktif Pusat')
            ->assertDontSee('Aktif Internal');
    }

    public function test_pengguna_tanpa_izin_tidak_dapat_membuka_katalog(): void
    {
        $guest = User::factory()->create(['username' => 'tanpa_izin']);

        Livewire::actingAs($guest)->test(InnovationIndex::class)->assertForbidden();
    }

    public function test_pengguna_biasa_tidak_dapat_menjalankan_crud(): void
    {
        $innovation = Innovation::create($this->innovationData('Kartu Aman', 'internal'));

        Livewire::actingAs($this->user)
            ->test(InnovationIndex::class)
            ->call('openCreate')
            ->assertForbidden();

        $this->assertDatabaseHas('innovations', ['id' => $innovation->id, 'title' => 'Kartu Aman']);
    }

    public function test_pengelola_dapat_membuat_mengubah_menonaktifkan_dan_menghapus_kartu(): void
    {
        $component = Livewire::actingAs($this->manager)->test(InnovationIndex::class);

        $component->call('openCreate')
            ->set('formCategory', 'external')
            ->set('formTitle', 'Portal Eksternal')
            ->set('formDescription', 'Akses portal eksternal.')
            ->set('formUrl', 'https://example.go.id/portal')
            ->set('formIcon', 'globe-alt')
            ->set('formAccent', 'green')
            ->set('formSortOrder', 3)
            ->call('saveInnovation')
            ->assertHasNoErrors();

        $innovation = Innovation::where('title', 'Portal Eksternal')->firstOrFail();

        $component->call('openEdit', $innovation->id)
            ->set('formTitle', 'Portal Eksternal Revisi')
            ->call('saveInnovation')
            ->call('toggleActive', $innovation->id);

        $this->assertDatabaseHas('innovations', [
            'id' => $innovation->id,
            'title' => 'Portal Eksternal Revisi',
            'is_active' => false,
        ]);

        $component->call('deleteInnovation', $innovation->id);

        $this->assertDatabaseMissing('innovations', ['id' => $innovation->id]);
    }

    public function test_data_kartu_dengan_nilai_tidak_valid_ditolak(): void
    {
        Livewire::actingAs($this->manager)
            ->test(InnovationIndex::class)
            ->call('openCreate')
            ->set('formCategory', 'luar')
            ->set('formTitle', '')
            ->set('formUrl', 'javascript:alert(1)')
            ->set('formIcon', 'ikon-tidak-dikenal')
            ->set('formAccent', 'warna-tidak-dikenal')
            ->call('saveInnovation')
            ->assertHasErrors(['formCategory', 'formTitle', 'formUrl', 'formIcon', 'formAccent']);
    }

    public function test_katalog_menampilkan_tiga_tab_dan_tautan_kartu(): void
    {
        Innovation::create($this->innovationData('Kartu Internal', 'internal'));

        Livewire::actingAs($this->user)
            ->test(InnovationIndex::class)
            ->assertSee('Inovasi Internal')
            ->assertSee('Inovasi Eksternal')
            ->assertSee('Inovasi Pusat')
            ->assertDontSee('Buka Inovasi')
            ->assertSee('Buka')
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);
    }

    public function test_kartu_inovasi_memakai_struktur_visual_yang_sama_dengan_kartu_lembur(): void
    {
        Innovation::create($this->innovationData('Kartu Internal', 'internal'));

        $html = Livewire::actingAs($this->user)->test(InnovationIndex::class)->html();
        preg_match('/<article wire:key="innovation-\d+".*?<\/article>/s', $html, $matches);
        $card = $matches[0] ?? '';

        // Kartu dinamis harus memiliki kepala visual, isi terbatas, dan CTA di bagian bawah.
        $this->assertNotSame('', $card);
        $this->assertStringContainsString('aspect-[16/9]', $card);
        $this->assertStringContainsString('bg-gradient-to-br', $card);
        $this->assertStringContainsString('line-clamp-2', $card);
        $this->assertStringContainsString('line-clamp-3', $card);
        $this->assertStringContainsString('mt-auto pt-4', $card);
        $this->assertStringContainsString('target="_blank"', $card);
        $this->assertStringContainsString('rel="noopener noreferrer"', $card);
        $this->assertStringNotContainsString('innovation-admin-toolbar', $card);
    }

    public function test_kartu_generator_lembur_tetap_tersedia_di_tab_internal(): void
    {
        Livewire::actingAs($this->user)
            ->test(InnovationIndex::class)
            ->assertSee('Generator Lembur')
            ->assertSee('Buka')
            ->assertDontSee('Buka Form')
            ->assertSee('images/generator/generator-lembur', false)
            ->assertSee(route('generator.overtime'), false);
    }

    public function test_pengguna_biasa_tidak_melihat_kontrol_pengelolaan(): void
    {
        Livewire::actingAs($this->user)
            ->test(InnovationIndex::class)
            ->assertDontSee('Tambah Inovasi')
            ->assertDontSee('Kelola');
    }

    public function test_pengelola_melihat_kontrol_dan_kartu_nonaktif(): void
    {
        Innovation::create($this->innovationData('Kartu Nonaktif', 'internal', ['is_active' => false]));

        Livewire::actingAs($this->manager)
            ->test(InnovationIndex::class)
            ->assertSee('Tambah Inovasi')
            ->assertSee('Kartu Nonaktif')
            ->assertSee('Nonaktif')
            ->assertSee('innovation-admin-toolbar', false)
            ->assertSee('Edit')
            ->assertSee('Hapus');
    }

    private function innovationData(string $title, string $category, array $overrides = []): array
    {
        return array_merge([
            'category' => $category,
            'title' => $title,
            'description' => 'Deskripsi singkat.',
            'url' => 'https://example.go.id/inovasi',
            'icon' => 'rocket-launch',
            'accent' => 'blue',
            'sort_order' => 0,
            'is_active' => true,
        ], $overrides);
    }
}
