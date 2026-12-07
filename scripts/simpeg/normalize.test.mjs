import assert from 'node:assert/strict';
import test from 'node:test';

import { normalizeRecord } from './normalize.mjs';

test('normalizer hanya mengeluarkan field allowlist dan merapikan teks', () => {
  const result = normalizeRecord({
    nip: ' 199001012020011001 ',
    name: ' Budi Santoso ',
    employment_status: ' PNS ',
    team: ' Tim Data ',
    position: ' Statistisi ',
    rank: ' Penata ',
    grade: ' III/a ',
    rank_start_date: '2024-04-01',
    next_salary_review_date: '01/04/2026',
    retirement_date: '01-01-2045',
    nik: '3200000000000000',
    alamat: 'Alamat rahasia',
    rekening: '123456789',
    password: 'jangan-kirim',
  });

  assert.deepEqual(result, {
    nip: '199001012020011001',
    name: 'Budi Santoso',
    employment_status: 'PNS',
    team: 'Tim Data',
    position: 'Statistisi',
    rank: 'Penata',
    grade: 'III/a',
    rank_start_date: '2024-04-01',
    next_salary_review_date: '2026-04-01',
    retirement_date: '2045-01-01',
  });
});

test('normalizer mempertahankan tanggal tidak dikenal agar API menahan record sebagai issue', () => {
  const result = normalizeRecord({
    nip: '199001012020011001',
    rank_start_date: '31/02/2024',
  });

  assert.equal(result.rank_start_date, '31/02/2024');
});

test('field kosong atau tidak hadir tidak dikirim untuk menghindari penghapusan data lama', () => {
  const result = normalizeRecord({
    nip: '199001012020011001',
    name: '  ',
    employment_status: null,
    next_salary_review_date: '',
  });

  assert.deepEqual(result, { nip: '199001012020011001' });
});

test('normalizer menolak NIP yang bukan string agar angka nol awal tidak hilang', () => {
  assert.throws(
    () => normalizeRecord({ nip: 199001012020011001 }),
    { name: 'TypeError', message: 'NIP harus berupa string.' },
  );
});

test('normalizer menolak record yang bukan objek', () => {
  assert.throws(
    () => normalizeRecord('199001012020011001'),
    { name: 'TypeError', message: 'Record SIMPEG harus berupa objek.' },
  );
});
