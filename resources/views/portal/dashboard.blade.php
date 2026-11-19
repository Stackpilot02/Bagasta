<x-layouts.portal
  :title="$title"
  :subtitle="'Ringkasan aktivitas dan informasi kantor hari ini.'"
>
  @php
    $metricCards = [
      ['label' => 'Pegawai Aktif', 'value' => $metrics['employees_active'], 'icon' => 'o-users', 'route' => 'employee.directory', 'permission' => null],
      ['label' => 'Arsip Digital', 'value' => $metrics['archives_total'], 'icon' => 'o-archive-box', 'route' => 'archive.index', 'permission' => 'arsip.view'],
      ['label' => 'Template Aktif', 'value' => $metrics['templates_active'], 'icon' => 'o-document-duplicate', 'route' => 'document-center.index', 'permission' => null],
      ['label' => 'Agenda Hari Ini', 'value' => $metrics['agenda_today'], 'icon' => 'o-calendar', 'route' => 'agenda.index', 'permission' => 'agenda.view'],
      ['label' => 'Entri Kinerja', 'value' => $metrics['performance_entries'], 'icon' => 'o-chart-bar', 'route' => 'performance.index', 'permission' => null],
    ];

    $ceiling = $budgetSummary['current_ceiling'] ?? 0.0;
    $realization = $budgetSummary['total_realizations'] ?? 0.0;
    $percentage = $budgetSummary['realization_percentage'] ?? 0.0;
  @endphp

  <section class="mb-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-lg font-bold tracking-tight text-ink-900">Dashboard Eksekutif</h2>
        <p class="mt-0.5 text-sm text-ink-500">Ringkasan layanan portal per {{ $now->translatedFormat('j F Y') }}.</p>
      </div>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-5">
      @foreach ($metricCards as $card)
        @if ($card['permission'] === null || auth()->user()->can($card['permission']))
          <a href="{{ route($card['route']) }}" class="group rounded-xl border border-border-200 bg-white p-4 shadow-sm transition-colors hover:border-primary-300 hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-primary-500">
            <div class="flex items-center justify-between">
              <span class="text-xs font-medium text-ink-500">{{ $card['label'] }}</span>
              <x-dynamic-component :component="'heroicon-' . $card['icon']" class="h-4 w-4 text-ink-400 group-hover:text-primary-600" />
            </div>
            <div class="mt-2 font-mono text-2xl font-bold tabular-nums text-ink-900">{{ number_format($card['value'], 0, ',', '.') }}</div>
          </a>
        @endif
      @endforeach
    </div>
  </section>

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
          @can('keuangan.view')
            <a href="{{ route('finance.dashboard') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Detail &rarr;</a>
          @endcan
        </div>
        <div class="mt-2 rounded-xl border border-border-200 bg-surface-100 p-4">
          <div class="flex items-baseline justify-between">
            <div class="font-mono text-xl font-bold tabular-nums text-ink-900">Rp {{ number_format($ceiling, 0, ',', '.') }}</div>
            <span class="rounded-md bg-white px-2 py-0.5 text-xs font-medium text-ink-500">{{ number_format($percentage, 2, ',', '.') }}%</span>
          </div>
          @if ($budgetSummary === null || $ceiling <= 0)
            <p class="mt-1 text-xs text-ink-500">Belum ada data anggaran aktif untuk tahun ini.</p>
          @else
            <p class="mt-1 text-xs text-ink-500">Realisasi Rp {{ number_format($realization, 0, ',', '.') }} dari pagu Rp {{ number_format($ceiling, 0, ',', '.') }}.</p>
          @endif
          <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-border-200">
            <div class="h-full rounded-full bg-primary-600 transition-all duration-500" style="width: {{ min(100, max(0, $percentage)) }}%"></div>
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
      <h3 class="text-sm font-semibold text-ink-700">Akses Cepat 7 Modul Prioritas</h3>
      <div class="mt-3 flex flex-wrap gap-2">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-chart-pie class="h-4 w-4 text-ink-400" /> Dashboard
        </a>
        <a href="{{ route('employee.directory') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-users class="h-4 w-4 text-ink-400" /> Kepegawaian
        </a>
        @can('keuangan.view')
          <a href="{{ route('finance.dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
            <x-heroicon-o-banknotes class="h-4 w-4 text-ink-400" /> Keuangan
          </a>
        @endcan
        @can('perencanaan_hukum.view')
          <a href="{{ route('planning-legal.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
            <x-heroicon-o-scale class="h-4 w-4 text-ink-400" /> Perencanaan &amp; Hukum
          </a>
        @endcan
        <a href="{{ route('archive.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-archive-box class="h-4 w-4 text-ink-400" /> Arsip Digital
        </a>
        <a href="{{ route('generator.overtime') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-document-duplicate class="h-4 w-4 text-ink-400" /> Generator
        </a>
        <a href="{{ route('document-center.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
          <x-heroicon-o-folder-open class="h-4 w-4 text-ink-400" /> Pusat Dokumen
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
