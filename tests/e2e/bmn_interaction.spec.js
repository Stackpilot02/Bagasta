import { test, expect } from '@playwright/test';

const BASE_URL = 'http://127.0.0.1:8000';

test('Tambah Aset BMN Modal muncul dan bisa diinput', async ({ page }) => {
  // Login sebagai superadmin
  await page.goto(`${BASE_URL}/login`);
  await page.fill('#username', 'superadmin');
  await page.fill('#password', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(`${BASE_URL}/`);

  // Buka halaman BMN
  await page.goto(`${BASE_URL}/bmn`);
  await expect(page.getByRole('heading', { level: 1 }).filter({ hasText: 'Barang Milik Negara' }).first()).toBeVisible();

  // Klik tombol Tambah Aset
  const tambahButton = page.locator('button:has-text("Tambah Aset")');
  await expect(tambahButton).toBeVisible();
  await tambahButton.click();

  // Modal form harus muncul
  await expect(page.locator('h2:has-text("Tambah Aset BMN")')).toBeVisible({ timeout: 5000 });

  const uid = Date.now().toString().slice(-4);
  const code = `BMN-${uid}`;
  const name = `Laptop ThinkPad ${uid}`;

  // Input data aset
  await page.fill('input[wire\\:model="assetCode"]', code);
  await page.fill('input[wire\\:model="nup"]', uid);
  await page.fill('input[wire\\:model="name"]', name);
  await page.fill('input[wire\\:model="brand"]', 'Lenovo');
  await page.fill('input[wire\\:model="typeModel"]', 'T14 Gen 3');

  // Submit form
  await page.click('button[type="submit"]:has-text("Simpan")');

  // Modal tertutup dan data muncul di tabel
  await expect(page.locator('h2:has-text("Tambah Aset BMN")')).toBeHidden({ timeout: 10000 });
  await expect(page.locator(`text=${name}`)).toBeVisible({ timeout: 10000 });
});
