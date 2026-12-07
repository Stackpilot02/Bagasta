const TEXT_FIELDS = [
  'name',
  'employment_status',
  'team',
  'position',
  'rank',
  'grade',
];

const DATE_FIELDS = [
  'rank_start_date',
  'next_salary_review_date',
  'retirement_date',
];

export function normalizeRecord(record) {
  if (!record || typeof record !== 'object' || Array.isArray(record)) {
    throw new TypeError('Record SIMPEG harus berupa objek.');
  }

  if (typeof record.nip !== 'string') {
    throw new TypeError('NIP harus berupa string.');
  }

  const nip = record.nip.trim();

  if (nip === '') {
    throw new TypeError('NIP tidak boleh kosong.');
  }

  const normalized = { nip };

  for (const field of TEXT_FIELDS) {
    const value = normalizeText(record[field], field);

    if (value !== undefined) {
      normalized[field] = value;
    }
  }

  for (const field of DATE_FIELDS) {
    const value = normalizeDate(record[field], field);

    if (value !== undefined) {
      normalized[field] = value;
    }
  }

  return normalized;
}

function normalizeText(value, field) {
  if (value === undefined || value === null) {
    return undefined;
  }

  if (typeof value !== 'string') {
    throw new TypeError(`Field ${field} harus berupa teks.`);
  }

  const trimmed = value.trim();

  return trimmed === '' ? undefined : trimmed;
}

function normalizeDate(value, field) {
  const text = normalizeText(value, field);

  if (text === undefined) {
    return undefined;
  }

  const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);

  if (isoMatch && isValidDate(isoMatch[1], isoMatch[2], isoMatch[3])) {
    return text;
  }

  const localizedMatch = text.match(/^(\d{1,2})[./-](\d{1,2})[./-](\d{4})$/);

  if (localizedMatch) {
    const [, day, month, year] = localizedMatch;

    if (isValidDate(year, month, day)) {
      return `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
    }
  }

  // Biarkan nilai bermasalah diteruskan agar BAGASTA mencatat issue per baris.
  return text;
}

function isValidDate(year, month, day) {
  const numericYear = Number(year);
  const numericMonth = Number(month);
  const numericDay = Number(day);
  const date = new Date(Date.UTC(numericYear, numericMonth - 1, numericDay));

  return date.getUTCFullYear() === numericYear
    && date.getUTCMonth() === numericMonth - 1
    && date.getUTCDate() === numericDay;
}
