<x-layouts.portal
  :title="$title"
  :subtitle="'Ringkasan aktivitas dan informasi kantor hari ini.'"
>
  <div class="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="text-xs uppercase tracking-wider text-ink-400">Selamat Datang</p>
          <h2 class="mt-0.5 text-xl font-bold tracking-tight text-ink-900">{{ $user->username }}</h2>
        </div>
        <div class="rounded-lg bg-surface-100 px-3 py-1.5 text-xs font-medium text-ink-600">{{ $now->translatedFormat('l, j F Y') }}</div>
      </div>

      <div class="mt-6">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-semibold text-ink-700">Pagu & Realisasi</h3>
          <a href="{{ route('finance.dashboard') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Detail &rarr;</a>
        </div>
        <div class="mt-2 rounded-xl border border-border-200 bg-surface-100 p-4">
          <div class="flex items-baseline justify-between">
            <div class="font-mono text-xl font-bold tabular-nums text-ink-900">Rp 0</div>
            <span class="rounded-md bg-white px-2 py-0.5 text-xs font-medium text-ink-500">0%</span>
          </div>
          <p class="mt-1 text-xs text-ink-500">Belum ada data anggaran aktif untuk tahun ini.</p>
          <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-border-200">
            <div class="h-full w-0 rounded-full bg-primary-600 transition-all duration-500"></div>
          </div>
        </div>
      </div>
    </section>

    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold text-ink-700">Agenda Hari Ini</h3>
        <a href="{{ route('agenda.index') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Lihat Semua</a>
      </div>
      <div class="mt-4 space-y-3">
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border-200 bg-surface-100/50 py-8 px-4 text-center">
          <x-heroicon-o-calendar class="h-8 w-8 text-ink-300" />
          <p class="mt-2 text-sm text-ink-500">Tidak ada agenda kantor terjadwal hari ini.</p>
        </div>
      </div>
    </section>
  </div>

  <section class="mt-5 rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="inline-flex h-2 w-2 rounded-full bg-accent-500"></span>
          <h3 class="text-sm font-semibold text-ink-700">Lembar Kerja Triwulanan</h3>
        </div>
        <p class="mt-1 text-sm text-ink-600">Monitoring pengisian dan capaian kinerja Ketua Tim per triwulan.</p>
      </div>
      <a href="{{ route('performance.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-800 transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
        Buka Modul Kinerja
      </a>
    </div>
  </section>

  <div class="mt-5 grid gap-5 xl:grid-cols-[1fr_1.2fr]">
    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
      <h3 class="text-sm font-semibold text-ink-700">Akses Cepat</h3>
      <div class="mt-3 flex flex-wrap gap-2">
        <a href="{{ route('generator.overtime') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-document-duplicate class="h-4 w-4 text-ink-400" /> Lembur
        </a>
        <a href="{{ route('archive.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-archive-box class="h-4 w-4 text-ink-400" /> Arsip
        </a>
        <a href="{{ route('asset.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-cube class="h-4 w-4 text-ink-400" /> BMN
        </a>
        <a href="{{ route('helpdesk.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-lifebuoy class="h-4 w-4 text-ink-400" /> Helpdesk
        </a>
      </div>
    </section>

    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold text-ink-700">Pengumuman Terbaru</h3>
        <a href="{{ route('announcement.index') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Lihat Semua</a>
      </div>
      <div class="mt-3 flex flex-col items-center justify-center rounded-xl border border-dashed border-border-200 bg-surface-100/50 py-6 px-4 text-center">
        <x-heroicon-o-megaphone class="h-7 w-7 text-ink-300" />
        <p class="mt-2 text-sm text-ink-500">Belum ada pengumuman baru untuk Anda.</p>
      </div>
    </section>
  </div>
</x-layouts.portal>
