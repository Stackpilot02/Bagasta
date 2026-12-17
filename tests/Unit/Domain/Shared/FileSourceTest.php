<?php

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Support\FileSource;
use Tests\TestCase;

class FileSourceTest extends TestCase
{
    public function test_label_for_memakai_label_modul_dan_detail(): void
    {
        $this->assertSame('Kepegawaian', FileSource::labelFor('kepegawaian'));
        $this->assertSame('Kepegawaian › Dokumen Pegawai', FileSource::labelFor('kepegawaian', 'Dokumen Pegawai'));
        $this->assertSame('Kepegawaian', FileSource::labelFor('kepegawaian', '   '));
        $this->assertSame('Arsip', FileSource::labelFor('arsip'));
        $this->assertSame('Lainnya', FileSource::labelFor('modul_tidak_dikenal'));
    }

    public function test_visibility_for_membatasi_modul_kepegawaian_saja(): void
    {
        $this->assertSame('restricted', FileSource::visibilityFor('kepegawaian'));
        $this->assertSame('internal', FileSource::visibilityFor('kinerja'));
        $this->assertSame('internal', FileSource::visibilityFor('modul_tidak_dikenal'));
    }

    public function test_resolve_preview_mime_dari_mime_ekstensi_atau_nama(): void
    {
        $this->assertSame('application/pdf', FileSource::resolvePreviewMime('application/pdf', 'pdf', 'surat.pdf'));
        $this->assertSame('application/pdf', FileSource::resolvePreviewMime('application/octet-stream', 'PDF', 'scan.pdf'));
        $this->assertSame('image/jpeg', FileSource::resolvePreviewMime('application/octet-stream', null, 'foto.JPG'));
        $this->assertSame('image/png', FileSource::resolvePreviewMime(null, null, 'gambar.png'));
        $this->assertNull(FileSource::resolvePreviewMime('text/plain', 'txt', 'catatan.txt'));
        $this->assertNull(FileSource::resolvePreviewMime(null, null, null));
    }

    public function test_is_previewable_untuk_pdf_gambar_dan_menolak_arsip_zip(): void
    {
        $this->assertTrue(FileSource::isPreviewable('application/pdf', 'pdf', 'surat.pdf'));
        $this->assertTrue(FileSource::isPreviewable('image/png', 'png', 'gambar.png'));
        $this->assertTrue(FileSource::isPreviewable('application/octet-stream', 'webp', 'foto.webp'));
        $this->assertFalse(FileSource::isPreviewable('application/zip', 'zip', 'arsip.zip'));
        $this->assertFalse(FileSource::isPreviewable('application/msword', 'doc', 'dokumen.doc'));
    }
}
