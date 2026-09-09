import { test, expect } from '@playwright/test';

const BASE_URL = 'http://127.0.0.1:8000';

async function loginAsSuperAdmin(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('#username', 'superadmin');
  await page.fill('#password', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(`${BASE_URL}/`);
  await expect(page.locator('text=superadmin').first()).toBeVisible({ timeout: 10000 });
}

test.describe('BAGASTA End-to-End Suite', () => {

  test('1. Validasi Login Form (Gagal & Berhasil)', async ({ page }) => {
    await page.goto(`${BASE_URL}/login`);
    await expect(page).toHaveTitle(/BAGASTA/);
    await expect(page.locator('h2:has-text("Masuk ke BAGASTA")')).toBeVisible();

    // Test password salah
    await page.fill('#username', 'superadmin');
    await page.fill('#password', 'passwordsalah');
    await page.click('button[type="submit"]');
    await expect(page.locator('text=Username atau password salah.')).toBeVisible({ timeout: 10000 });

    // Test login sukses
    await page.fill('#username', 'superadmin');
    await page.fill('#password', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL(`${BASE_URL}/`);
    await expect(page.locator('text=superadmin').first()).toBeVisible();
  });

  test('2. Navigasi Seluruh Modul Portal Utama', async ({ page }) => {
    await loginAsSuperAdmin(page);

    const navModules = [
      { url: '/keuangan', titleText: 'Keuangan - Transparansi Anggaran' },
      { url: '/kinerja', titleText: 'Kinerja Pegawai' },
      { url: '/kepegawaian', titleText: 'Direktori Pegawai' },
      { url: '/bmn', titleText: 'Barang Milik Negara (BMN)' },
      { url: '/perlengkapan', titleText: 'Perlengkapan & Rumah Tangga' },
      { url: '/perencanaan-hukum', titleText: 'Perencanaan & Produk Hukum' },
      { url: '/persuratan', titleText: 'Persuratan' },
      { url: '/arsip', titleText: 'Arsip Digital' },
      { url: '/dokumentasi', titleText: 'Dokumentasi Kegiatan' },
      { url: '/generator/lembur', titleText: 'Generator Laporan Lembur' },
      { url: '/pusat-dokumen', titleText: 'Pusat Dokumen' },
      { url: '/agenda', titleText: 'Agenda' },
      { url: '/pengumuman', titleText: 'Pengumuman' },
      { url: '/helpdesk', titleText: 'Helpdesk' },
      { url: '/audit-log', titleText: 'Audit Log' },
      { url: '/users', titleText: 'Manajemen Pengguna' },
      { url: '/roles', titleText: 'Role & Hak Akses' },
      { url: '/settings', titleText: 'Pengaturan Sistem' },
      { url: '/search', titleText: 'Pencarian' },
    ];

    for (const item of navModules) {
      await page.goto(`${BASE_URL}${item.url}`);
      await expect(page).toHaveURL(`${BASE_URL}${item.url}`);
      await expect(page.getByRole('heading', { level: 1 }).filter({ hasText: item.titleText }).first()).toBeVisible({ timeout: 10000 });
    }
  });

  test('3. Filament Admin Panel & Autentikasi', async ({ page }) => {
    await page.goto(`${BASE_URL}/admin`);
    await page.waitForLoadState('networkidle');
    await expect(page).toHaveURL(/admin/, { timeout: 10000 });
  });

  test('4. Flow Logout Pengguna', async ({ page }) => {
    await loginAsSuperAdmin(page);
    await page.click('button:has-text("SU")');
    await page.click('button:has-text("Keluar")');
    await page.waitForURL(`${BASE_URL}/login`);
    await expect(page.locator('h2:has-text("Masuk ke BAGASTA")')).toBeVisible();
  });

});
