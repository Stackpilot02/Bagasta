<div class="max-w-4xl space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-6 shadow-sm">
    <h2 class="text-base font-semibold text-ink-900">Informasi Sistem & Lingkungan</h2>
    <p class="mt-1 text-sm text-ink-500">Status konfigurasi runtime aplikasi BAGASTA.</p>

    <div class="mt-6 divide-y divide-border-200 rounded-xl border border-border-200">
      <div class="flex items-center justify-between p-4 text-sm">
        <span class="font-medium text-ink-600">Nama Aplikasi</span>
        <span class="font-semibold text-ink-900">{{ $appVersion }}</span>
      </div>
      <div class="flex items-center justify-between p-4 text-sm">
        <span class="font-medium text-ink-600">Versi Laravel</span>
        <span class="font-semibold text-ink-900">{{ $laravelVersion }}</span>
      </div>
      <div class="flex items-center justify-between p-4 text-sm">
        <span class="font-medium text-ink-600">Versi PHP</span>
        <span class="font-semibold text-ink-900">{{ $phpVersion }}</span>
      </div>
      <div class="flex items-center justify-between p-4 text-sm">
        <span class="font-medium text-ink-600">Driver Database Aktif</span>
        <span class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-semibold text-primary-700 uppercase">{{ $databaseDriver }}</span>
      </div>
      <div class="flex items-center justify-between p-4 text-sm">
        <span class="font-medium text-ink-600">Nama Database</span>
        <span class="font-semibold text-ink-900">{{ $databaseName }}</span>
      </div>
      <div class="flex items-center justify-between p-4 text-sm">
        <span class="font-medium text-ink-600">Timezone</span>
        <span class="font-semibold text-ink-900">{{ config('app.timezone') }}</span>
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="text-base font-semibold text-ink-900">Panel Administrasi Lanjutan</h2>
        <p class="mt-1 text-sm text-ink-500">Akses modul master data lengkap di Filament Admin.</p>
      </div>
      <a href="/admin" class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600">
        Buka Filament Admin
      </a>
    </div>
  </div>
</div>
