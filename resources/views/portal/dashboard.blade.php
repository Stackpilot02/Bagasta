<x-layouts.portal
  :title="$title"
  :subtitle="'Ringkasan aktivitas dan informasi kantor hari ini.'"
>
  <div class="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="text-sm text-ink-500">Selamat datang,</p>
          <h2 class="mt-0.5 text-xl font-bold text-ink-900">{{ $user->username }}</h2>
        </div>
        <div class="rounded-lg bg-surface-100 px-3 py-1.5 text-xs font-medium text-ink-600">{{ $now->translatedFormat('l, j M Y') }}</div>
      </div>

      <div class="mt-6">
        <h3 class="text-sm font-semibold text-ink-700">Pagu & Realisasi</h3>
        <div class="mt-2 rounded-xl border border-border-200 bg-app-bg p-4">
          <div class="text-lg font-bold text-ink-900">Rp 0</div>
          <p class="mt-1 text-xs text-ink-500">Belum ada data anggaran tahun ini.</p>
          <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-surface-100">
            <div class="h-full w-0 rounded-full bg-primary-600"></div>
          </div>
        </div>
      </div>
    </section>

    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
      <h3 class="text-sm font-semibold text-ink-700">Agenda Hari Ini</h3>
      <div class="mt-3 space-y-3">
        <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-4 text-center text-sm text-ink-500">Belum ada agenda hari ini.</div>
      </div>
    </section>
  </div>

  <section class="mt-5 rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <h3 class="text-sm font-semibold text-ink-700">Kinerja Triwulan III</h3>
    <p class="mt-1 text-sm text-ink-600">Belum ada data pengisian lembar kerja triwulan untuk tahun ini.</p>
    <a href="#" class="mt-3 inline-flex items-center gap-2 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">
      Lihat Kinerja
    </a>
  </section>

  <div class="mt-5 grid gap-5 xl:grid-cols-[1fr_1.2fr]">
    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
      <h3 class="text-sm font-semibold text-ink-700">Quick Access</h3>
      <div class="mt-3 flex flex-wrap gap-2">
        <a href="#" class="rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Lembur</a>
        <a href="#" class="rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Arsip</a>
        <a href="#" class="rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">BMN</a>
        <a href="#" class="rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Helpdesk</a>
      </div>
    </section>

    <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
      <h3 class="text-sm font-semibold text-ink-700">Pengumuman</h3>
      <div class="mt-3 rounded-xl border border-dashed border-border-200 bg-app-bg p-4 text-center text-sm text-ink-500">Belum ada pengumuman terbaru.</div>
    </section>
  </div>
</x-layouts.portal>
