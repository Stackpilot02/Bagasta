<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandAssetTest extends TestCase
{
    public function test_halaman_login_memakai_logo_dan_favicon_baru(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('images/brand/bagasta-logo.png?v=3', false)
            ->assertSee('images/brand/bagasta-icon.png?v=2', false)
            ->assertSee('favicon.ico?v=2', false)
            ->assertSee('apple-touch-icon.png?v=2', false);
    }

    public function test_aset_brand_tersedia_dan_berdimensi_benar(): void
    {
        foreach (['images/brand/bagasta-icon.png' => [512, 512], 'apple-touch-icon.png' => [180, 180]] as $path => [$width, $height]) {
            $this->assertFileExists(public_path($path));
            $size = getimagesize(public_path($path));
            $this->assertNotFalse($size);
            $this->assertSame($width, $size[0], $path);
            $this->assertSame($height, $size[1], $path);
        }

        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('images/brand/bagasta-logo.png'));
        $this->assertFileExists(public_path('logo_bagasta.png'));

        $logo = getimagesize(public_path('images/brand/bagasta-logo.png'));
        $this->assertNotFalse($logo);
        $this->assertSame(1200, $logo[0]);
        $this->assertSame(400, $logo[1]);
    }
}
