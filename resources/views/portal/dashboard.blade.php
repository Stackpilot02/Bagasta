<x-layouts.portal :title="$title" :subtitle="'Ringkasan layanan dan informasi kantor hari ini.'">
  {{-- Header: sapaan --}}
  <section class="mb-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="text-xs uppercase tracking-wider text-ink-400">Selamat Datang</p>
        <h2 class="mt-0.5 text-xl font-bold tracking-tight text-ink-900">{{ $greetingName }}</h2>
      </div>
      <div class="rounded-lg bg-surface-100 px-3 py-1.5 text-xs font-medium text-ink-600">{{ $now->translatedFormat('l, j F Y') }}</div>
    </div>
  </section>

  {{-- KPI Strip --}}
  <section class="mb-5">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
      @php
        $metricCards = [
          ['label' => 'Pegawai Aktif', 'value' => $metrics['employees_active'], 'icon' => 'o-users', 'route' => 'employee.directory', 'permission' => null],
          ['label' => 'Arsip Digital', 'value' => $metrics['archives_total'], 'icon' => 'o-archive-box', 'route' => 'archive.index', 'permission' => 'arsip.view'],
          ['label' => 'Template Aktif', 'value' => $metrics['templates_active'], 'icon' => 'o-document-duplicate', 'route' => 'document-center.index', 'permission' => null],
          ['label' => 'Agenda Hari Ini', 'value' => $metrics['agenda_today'], 'icon' => 'o-calendar', 'route' => 'agenda.index', 'permission' => 'agenda.view'],
          ['label' => 'Entri Kinerja', 'value' => $metrics['performance_entries'], 'icon' => 'o-chart-bar', 'route' => 'performance.index', 'permission' => null],
        ];
      @endphp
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

  {{-- Main: Komposisi Pegawai + Akses Cepat | Agenda Hari Ini + Pengumuman Terbaru --}}
  <div class="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
    <div class="space-y-5">
      {{-- Komposisi Pegawai Aktif --}}
      <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
        <h3 class="text-sm font-semibold text-ink-700">Komposisi Pegawai Aktif</h3>
        @php
          $compositionTotal = $employeeComposition['PNS'] + $employeeComposition['PPPK'] + $employeeComposition['CPNS'] + $employeeComposition['Lainnya'];
          $compositionRows = [
              ['PNS', $employeeComposition['PNS'], 'bg-primary-600'],
              ['PPPK', $employeeComposition['PPPK'], 'bg-accent-600'],
              ['CPNS', $employeeComposition['CPNS'], 'bg-danger'],
              ['Lainnya', $employeeComposition['Lainnya'], 'bg-ink-400'],
          ];
        @endphp
        @if ($compositionTotal === 0)
          <p class="mt-4 text-sm text-ink-500">Belum ada data pegawai aktif.</p>
        @else
          <div class="mt-3 space-y-3">
            @foreach ($compositionRows as [$statusLabel, $statusCount, $statusBarColor])
              @if ($statusCount > 0)
                <div>
                  <div class="mb-1 flex items-baseline justify-between">
                    <span class="text-sm font-medium text-ink-700">{{ $statusLabel }}</span>
                    <span class="tabular-nums text-sm text-ink-500">{{ $statusCount }} ({{ floor($statusCount / $compositionTotal * 100) }}%)</span>
                  </div>
                  <div class="h-2 w-full overflow-hidden rounded-full bg-border-200">
                    <div class="h-full rounded-full {{ $statusBarColor }} transition-all duration-500" style="width: {{ $statusCount / $compositionTotal * 100 }}%"></div>
                  </div>
                </div>
              @endif
            @endforeach
          </div>
        @endif
      </section>

      {{-- Akses Cepat 7 Modul Prioritas --}}
      <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
        <h3 class="text-sm font-semibold text-ink-700">Akses Cepat 7 Modul Prioritas</h3>
        <div class="mt-3 flex flex-wrap gap-2">
          <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-chart-pie class="h-4 w-4 text-ink-400" /> Dashboard</a>
          <a href="{{ route('employee.directory') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-users class="h-4 w-4 text-ink-400" /> Kepegawaian</a>
          @can('keuangan.view')
            <a href="{{ route('finance.dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-banknotes class="h-4 w-4 text-ink-400" /> Keuangan</a>
          @endcan
          @can('perencanaan_hukum.view')
            <a href="{{ route('planning-legal.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-scale class="h-4 w-4 text-ink-400" /> Perencanaan &amp; Hukum</a>
          @endcan
          <a href="{{ route('archive.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-archive-box class="h-4 w-4 text-ink-400" /> Arsip Digital</a>
          <a href="{{ route('generator.overtime') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-document-duplicate class="h-4 w-4 text-ink-400" /> Generator</a>
          <a href="{{ route('document-center.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-folder-open class="h-4 w-4 text-ink-400" /> Pusat Dokumen</a>
          <a href="{{ route('asset.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-cube class="h-4 w-4 text-ink-400" /> BMN</a>
          <a href="{{ route('helpdesk.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500"><x-heroicon-o-lifebuoy class="h-4 w-4 text-ink-400" /> Helpdesk</a>
        </div>
      </section>
    </div>

    <div class="space-y-5">
      {{-- Agenda Hari Ini --}}
      <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-semibold text-ink-700">Agenda Hari Ini</h3>
          <a href="{{ route('agenda.index') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Lihat Semua</a>
        </div>
        @if ($agendaToday->isEmpty())
          <p class="mt-4 text-sm text-ink-500">Tidak ada agenda terjadwal hari ini.</p>
        @else
          <div class="mt-3 space-y-2">
            @foreach ($agendaToday as $event)
              <div class="flex gap-3 rounded-lg border border-border-200 px-3 py-2">
                <span class="flex-shrink-0 font-mono text-xs tabular-nums text-ink-500">{{ $event->starts_at->format('H:i') }}</span>
                <div>
                  <p class="text-sm font-semibold text-ink-900">{{ $event->title }}</p>
                  @if ($event->location)
                    <p class="mt-0.5 text-xs text-ink-500">{{ $event->location }}</p>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </section>

      {{-- Pengumuman Terbaru --}}
      <section class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-semibold text-ink-700">Pengumuman Terbaru</h3>
          <a href="{{ route('announcement.index') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Lihat Semua</a>
        </div>
        @if ($announcements->isEmpty())
          <p class="mt-4 text-sm text-ink-500">Belum ada pengumuman baru.</p>
        @else
          <div class="mt-3 space-y-2">
            @foreach ($announcements as $announcement)
              <div class="rounded-lg border border-border-200 px-3 py-2">
                <div class="flex items-start justify-between gap-2">
                  <p class="text-sm font-semibold text-ink-900">{{ $announcement->title }}</p>
                  <span class="flex-shrink-0 rounded-md bg-surface-100 px-2 py-0.5 text-xs font-medium text-ink-600">{{ $announcement->priority }}</span>
                </div>
                @if ($announcement->expires_at)
                  <p class="mt-1 text-xs text-danger">Berakhir pada {{ $announcement->expires_at->format('d M Y') }}.</p>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </section>
    </div>
  </div>

  {{-- Pagu & Realisasi --}}
  <section class="mt-5 rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex items-center justify-between">
      <h3 class="text-sm font-semibold text-ink-700">Pagu &amp; Realisasi</h3>
      @can('keuangan.view')
        <a href="{{ route('finance.dashboard') }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Detail &rarr;</a>
      @endcan
    </div>
    @if ($budgetSummary === null || $ceiling <= 0)
      <p class="mt-4 text-sm text-ink-500">Belum ada data anggaran aktif untuk tahun ini.</p>
    @else
      <div class="mt-3">
        <div class="flex items-baseline justify-between">
          <div class="font-mono text-xl font-bold tabular-nums text-ink-900">Rp {{ number_format($ceiling, 0, ',', '.') }}</div>
          <span class="tabular-nums text-sm text-ink-600">Realisasi Rp {{ number_format($realization, 0, ',', '.') }}</span>
        </div>
        <div class="mt-1 text-xs text-ink-500">Persentase: {{ number_format($percentage, 2, ',', '.') }}%</div>
        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-border-200">
          <div class="h-full rounded-full bg-primary-600 transition-all duration-500" style="width: {{ min(100, max(0, $percentage)) }}%"></div>
        </div>
      </div>
    @endif
  </section>
</x-layouts.portal>
