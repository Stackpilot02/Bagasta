<x-layouts.portal :title="$title" :subtitle="'Ringkasan layanan dan informasi kantor hari ini.'">
  {{-- Header: Hero Sapaan BPS --}}
  <section class="relative mb-6 overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-gradient-to-r from-bps-blue-700 via-bps-blue-600 to-bps-green-700 p-5 text-white shadow-sm sm:p-6">
    <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-bps-orange-500/25 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-16 right-24 h-48 w-48 rounded-full bg-bps-green-500/25 blur-2xl"></div>

    <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-white ring-1 ring-white/20 backdrop-blur-xs">
          <span class="flex items-center gap-1" aria-hidden="true">
            <span class="h-2 w-2 rounded-full bg-sky-300"></span>
            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
            <span class="h-2 w-2 rounded-full bg-orange-400"></span>
          </span>
          Selamat Datang
        </div>
        <h2 class="mt-2 text-xl font-extrabold tracking-tight text-white sm:text-2xl">{{ $greetingName }}</h2>
        <p class="mt-0.5 text-xs text-bps-blue-100 sm:text-sm">Portal Terpadu BPS Kabupaten Padang Lawas</p>
      </div>
      <div class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25 backdrop-blur-xs">
        <x-heroicon-o-calendar-days class="h-4 w-4 text-orange-300" />
        {{ $now->translatedFormat('l, j F Y') }}
      </div>
    </div>
  </section>

  {{-- KPI Strip: Bento Color-Coded BPS (Biru - Hijau - Oranye) --}}
  <section class="mb-6">
    <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-5">
      @php
        $metricCards = [
          [
            'label' => 'Pegawai Aktif',
            'value' => $metrics['employees_active'],
            'icon' => 'o-users',
            'route' => 'employee.directory',
            'permission' => null,
            'bar' => 'bg-bps-blue-600',
            'card' => 'border-bps-blue-500/20 bg-gradient-to-br from-bps-blue-50/80 via-white to-white hover:border-bps-blue-500/50 hover:shadow-bps-blue-500/10',
            'iconBox' => 'bg-bps-blue-100 text-bps-blue-600 group-hover:bg-bps-blue-600 group-hover:text-white',
            'valueColor' => 'text-bps-blue-700',
          ],
          [
            'label' => 'Arsip Digital',
            'value' => $metrics['archives_total'],
            'icon' => 'o-archive-box',
            'route' => 'archive.index',
            'permission' => 'arsip.view',
            'bar' => 'bg-bps-blue-500',
            'card' => 'border-bps-blue-500/20 bg-gradient-to-br from-bps-blue-50/70 via-white to-white hover:border-bps-blue-500/50 hover:shadow-bps-blue-500/10',
            'iconBox' => 'bg-bps-blue-100 text-bps-blue-600 group-hover:bg-bps-blue-600 group-hover:text-white',
            'valueColor' => 'text-bps-blue-700',
          ],
          [
            'label' => 'Template Aktif',
            'value' => $metrics['templates_active'],
            'icon' => 'o-document-duplicate',
            'route' => 'document-center.index',
            'permission' => null,
            'bar' => 'bg-bps-orange-500',
            'card' => 'border-bps-orange-500/20 bg-gradient-to-br from-bps-orange-50/80 via-white to-white hover:border-bps-orange-500/50 hover:shadow-bps-orange-500/10',
            'iconBox' => 'bg-bps-orange-100 text-bps-orange-600 group-hover:bg-bps-orange-600 group-hover:text-white',
            'valueColor' => 'text-bps-orange-700',
          ],
          [
            'label' => 'Agenda Hari Ini',
            'value' => $metrics['agenda_today'],
            'icon' => 'o-calendar',
            'route' => 'agenda.index',
            'permission' => 'agenda.view',
            'bar' => 'bg-bps-orange-600',
            'card' => 'border-bps-orange-500/20 bg-gradient-to-br from-bps-orange-50/80 via-white to-white hover:border-bps-orange-500/50 hover:shadow-bps-orange-500/10',
            'iconBox' => 'bg-bps-orange-100 text-bps-orange-600 group-hover:bg-bps-orange-600 group-hover:text-white',
            'valueColor' => 'text-bps-orange-700',
          ],
          [
            'label' => 'Entri Kinerja',
            'value' => $metrics['performance_entries'],
            'icon' => 'o-chart-bar',
            'route' => 'performance.index',
            'permission' => null,
            'bar' => 'bg-bps-green-600',
            'card' => 'border-bps-green-500/20 bg-gradient-to-br from-bps-green-50/80 via-white to-white hover:border-bps-green-500/50 hover:shadow-bps-green-500/10',
            'iconBox' => 'bg-bps-green-100 text-bps-green-600 group-hover:bg-bps-green-600 group-hover:text-white',
            'valueColor' => 'text-bps-green-700',
          ],
        ];
      @endphp
      @foreach ($metricCards as $card)
        @if ($card['permission'] === null || auth()->user()->can($card['permission']))
          <a href="{{ route($card['route']) }}" class="group relative overflow-hidden rounded-2xl border p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-bps-blue-500 {{ $card['card'] }}">
            <div class="absolute inset-x-0 top-0 h-1 {{ $card['bar'] }}"></div>
            <div class="flex items-center justify-between pt-1">
              <span class="text-xs font-semibold text-ink-600">{{ $card['label'] }}</span>
              <span class="flex h-8 w-8 items-center justify-center rounded-xl transition-colors duration-200 {{ $card['iconBox'] }}">
                <x-dynamic-component :component="'heroicon-' . $card['icon']" class="h-4 w-4" />
              </span>
            </div>
            <div class="mt-3 font-mono text-2xl font-extrabold tabular-nums {{ $card['valueColor'] }}">{{ number_format($card['value'], 0, ',', '.') }}</div>
          </a>
        @endif
      @endforeach
    </div>
  </section>

  {{-- Monitoring Kepatuhan: kartu agregat/pribadi dari item monitoring aktif --}}
  <livewire:portal.monitoring.monitoring-cards />

  {{-- Main: Komposisi Pegawai + Akses Cepat | Agenda Hari Ini + Pengumuman Terbaru --}}
  <div class="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
    <div class="space-y-5">
      {{-- Komposisi Pegawai Aktif --}}
      <section class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm lg:p-6">
        <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-blue-50 text-bps-blue-600">
              <x-heroicon-o-users class="h-4 w-4" />
            </span>
            <h3 class="text-sm font-bold text-ink-900">Komposisi Pegawai Aktif</h3>
          </div>
          <span class="rounded-full bg-bps-blue-50 px-2.5 py-0.5 text-xs font-semibold text-bps-blue-700">Status SDM</span>
        </div>
        @php
          $compositionTotal = $employeeComposition['PNS'] + $employeeComposition['PPPK'] + $employeeComposition['CPNS'] + $employeeComposition['Lainnya'];
          $compositionRows = [
              ['PNS', $employeeComposition['PNS'], 'bg-bps-blue-600', 'bg-bps-blue-50 text-bps-blue-700'],
              ['PPPK', $employeeComposition['PPPK'], 'bg-bps-green-600', 'bg-bps-green-50 text-bps-green-700'],
              ['CPNS', $employeeComposition['CPNS'], 'bg-bps-orange-500', 'bg-bps-orange-50 text-bps-orange-700'],
              ['Lainnya', $employeeComposition['Lainnya'], 'bg-ink-400', 'bg-surface-100 text-ink-700'],
          ];
        @endphp
        @if ($compositionTotal === 0)
          <p class="mt-4 text-sm text-ink-500">Belum ada data pegawai aktif.</p>
        @else
          <div class="mt-4 space-y-3.5">
            @foreach ($compositionRows as [$statusLabel, $statusCount, $statusBarColor, $statusBadgeColor])
              @if ($statusCount > 0)
                <div>
                  <div class="mb-1.5 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 text-sm font-semibold text-ink-800">
                      <span class="h-2.5 w-2.5 rounded-full {{ $statusBarColor }}"></span>
                      {{ $statusLabel }}
                    </span>
                    <span class="rounded-lg px-2 py-0.5 tabular-nums text-xs font-semibold {{ $statusBadgeColor }}">{{ $statusCount }} ({{ floor($statusCount / $compositionTotal * 100) }}%)</span>
                  </div>
                  <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-100">
                    <div class="h-full rounded-full {{ $statusBarColor }} transition-all duration-500" style="width: {{ $statusCount / $compositionTotal * 100 }}%"></div>
                  </div>
                </div>
              @endif
            @endforeach
          </div>
        @endif
      </section>

      {{-- Akses Cepat 7 Modul Prioritas --}}
      <section class="relative overflow-hidden rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
        <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-orange-50 text-bps-orange-600">
              <x-heroicon-o-squares-2x2 class="h-4 w-4" />
            </span>
            <h3 class="text-sm font-bold text-ink-900">Akses Cepat 7 Modul Prioritas</h3>
          </div>
          <span class="rounded-full bg-bps-orange-50 px-2.5 py-0.5 text-xs font-semibold text-bps-orange-700">Pintasan Layanan</span>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
          <a href="{{ route('dashboard') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-blue-500/20 bg-bps-blue-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-blue-500/40 hover:bg-bps-blue-50 hover:text-bps-blue-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-blue-100 text-bps-blue-600 group-hover:bg-bps-blue-600 group-hover:text-white"><x-heroicon-o-chart-pie class="h-4 w-4" /></span>
            <span class="truncate">Dashboard</span>
          </a>
          <a href="{{ route('employee.directory') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-blue-500/20 bg-bps-blue-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-blue-500/40 hover:bg-bps-blue-50 hover:text-bps-blue-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-blue-100 text-bps-blue-600 group-hover:bg-bps-blue-600 group-hover:text-white"><x-heroicon-o-users class="h-4 w-4" /></span>
            <span class="truncate">Kepegawaian</span>
          </a>
          @can('keuangan.view')
            <a href="{{ route('finance.dashboard') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-green-500/20 bg-bps-green-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-green-500/40 hover:bg-bps-green-50 hover:text-bps-green-700 focus:outline-none focus:ring-2 focus:ring-bps-green-500">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-green-100 text-bps-green-600 group-hover:bg-bps-green-600 group-hover:text-white"><x-heroicon-o-banknotes class="h-4 w-4" /></span>
              <span class="truncate">Keuangan</span>
            </a>
          @endcan
          @can('perencanaan_hukum.view')
            <a href="{{ route('planning-legal.index') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-green-500/20 bg-bps-green-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-green-500/40 hover:bg-bps-green-50 hover:text-bps-green-700 focus:outline-none focus:ring-2 focus:ring-bps-green-500">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-green-100 text-bps-green-600 group-hover:bg-bps-green-600 group-hover:text-white"><x-heroicon-o-scale class="h-4 w-4" /></span>
              <span class="truncate">Perencanaan &amp; Hukum</span>
            </a>
          @endcan
          <a href="{{ route('archive.index') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-blue-500/20 bg-bps-blue-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-blue-500/40 hover:bg-bps-blue-50 hover:text-bps-blue-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-blue-100 text-bps-blue-600 group-hover:bg-bps-blue-600 group-hover:text-white"><x-heroicon-o-archive-box class="h-4 w-4" /></span>
            <span class="truncate">Arsip Digital</span>
          </a>
          <a href="{{ route('generator.overtime') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-orange-500/20 bg-bps-orange-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-orange-500/40 hover:bg-bps-orange-50 hover:text-bps-orange-700 focus:outline-none focus:ring-2 focus:ring-bps-orange-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-orange-100 text-bps-orange-600 group-hover:bg-bps-orange-600 group-hover:text-white"><x-heroicon-o-document-duplicate class="h-4 w-4" /></span>
            <span class="truncate">Generator</span>
          </a>
          <a href="{{ route('document-center.index') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-orange-500/20 bg-bps-orange-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-orange-500/40 hover:bg-bps-orange-50 hover:text-bps-orange-700 focus:outline-none focus:ring-2 focus:ring-bps-orange-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-orange-100 text-bps-orange-600 group-hover:bg-bps-orange-600 group-hover:text-white"><x-heroicon-o-folder-open class="h-4 w-4" /></span>
            <span class="truncate">Pusat Dokumen</span>
          </a>
          <a href="{{ route('asset.index') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-orange-500/20 bg-bps-orange-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-orange-500/40 hover:bg-bps-orange-50 hover:text-bps-orange-700 focus:outline-none focus:ring-2 focus:ring-bps-orange-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-orange-100 text-bps-orange-600 group-hover:bg-bps-orange-600 group-hover:text-white"><x-heroicon-o-cube class="h-4 w-4" /></span>
            <span class="truncate">BMN</span>
          </a>
          <a href="{{ route('helpdesk.index') }}" class="group flex items-center gap-2.5 rounded-xl border border-bps-green-500/20 bg-bps-green-50/40 p-2.5 text-sm font-semibold text-ink-800 transition-all hover:border-bps-green-500/40 hover:bg-bps-green-50 hover:text-bps-green-700 focus:outline-none focus:ring-2 focus:ring-bps-green-500">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-bps-green-100 text-bps-green-600 group-hover:bg-bps-green-600 group-hover:text-white"><x-heroicon-o-lifebuoy class="h-4 w-4" /></span>
            <span class="truncate">Helpdesk</span>
          </a>
        </div>
      </section>
    </div>

    <div class="space-y-5">
      {{-- Agenda Hari Ini --}}
      <section class="relative overflow-hidden rounded-2xl border border-bps-orange-500/20 bg-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-bps-orange-500"></div>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-orange-50 text-bps-orange-600">
              <x-heroicon-o-calendar class="h-4 w-4" />
            </span>
            <h3 class="text-sm font-bold text-ink-900">Agenda Hari Ini</h3>
          </div>
          <a href="{{ route('agenda.index') }}" class="rounded-lg bg-bps-orange-50 px-2.5 py-1 text-xs font-semibold text-bps-orange-700 transition-colors hover:bg-bps-orange-100">Lihat Semua</a>
        </div>
        @if ($agendaToday->isEmpty())
          <p class="mt-4 rounded-xl border border-dashed border-bps-orange-500/25 bg-bps-orange-50/30 p-4 text-sm text-ink-500">Tidak ada agenda terjadwal hari ini.</p>
        @else
          <div class="mt-4 space-y-2.5">
            @foreach ($agendaToday as $event)
              <div class="flex items-start gap-3 rounded-xl border border-bps-orange-500/20 bg-bps-orange-50/30 px-3.5 py-2.5">
                <span class="flex-shrink-0 rounded-lg bg-bps-orange-100 px-2 py-1 font-mono text-xs font-bold tabular-nums text-bps-orange-700">{{ $event->starts_at->format('H:i') }}</span>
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
      <section class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-bps-blue-600"></div>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-blue-50 text-bps-blue-600">
              <x-heroicon-o-megaphone class="h-4 w-4" />
            </span>
            <h3 class="text-sm font-bold text-ink-900">Pengumuman Terbaru</h3>
          </div>
          <a href="{{ route('announcement.index') }}" class="rounded-lg bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 transition-colors hover:bg-bps-blue-100">Lihat Semua</a>
        </div>
        @if ($announcements->isEmpty())
          <p class="mt-4 rounded-xl border border-dashed border-bps-blue-500/25 bg-bps-blue-50/30 p-4 text-sm text-ink-500">Belum ada pengumuman baru.</p>
        @else
          <div class="mt-4 space-y-2.5">
            @foreach ($announcements as $announcement)
              <div class="rounded-xl border border-bps-blue-500/20 bg-bps-blue-50/25 px-3.5 py-2.5">
                <div class="flex items-start justify-between gap-2">
                  <p class="text-sm font-semibold text-ink-900">{{ $announcement->title }}</p>
                  <span class="flex-shrink-0 rounded-full bg-bps-orange-100 px-2.5 py-0.5 text-xs font-semibold text-bps-orange-700">{{ $announcement->priority }}</span>
                </div>
                @if ($announcement->expires_at)
                  <p class="mt-1 text-xs font-medium text-danger">Berakhir pada {{ $announcement->expires_at->format('d M Y') }}.</p>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </section>
    </div>
  </div>

  {{-- Pagu & Realisasi --}}
  <section class="relative mt-5 overflow-hidden rounded-2xl border border-bps-green-500/25 bg-gradient-to-br from-bps-green-50/60 via-white to-white p-5 shadow-sm lg:p-6">
    <div class="absolute inset-x-0 top-0 h-1 bg-bps-green-600"></div>
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-green-100 text-bps-green-600">
          <x-heroicon-o-banknotes class="h-4 w-4" />
        </span>
        <h3 class="text-sm font-bold text-ink-900">Pagu &amp; Realisasi</h3>
      </div>
      @can('keuangan.view')
        <a href="{{ route('finance.dashboard') }}" class="rounded-lg bg-bps-green-50 px-3 py-1 text-xs font-semibold text-bps-green-700 transition-colors hover:bg-bps-green-100">Detail &rarr;</a>
      @endcan
    </div>
    @if ($budgetSummary === null || $ceiling <= 0)
      <p class="mt-4 text-sm text-ink-500">Belum ada data anggaran aktif untuk tahun ini.</p>
    @else
      <div class="mt-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
          <div class="font-mono text-xl font-extrabold tabular-nums text-bps-green-700">Rp {{ number_format($ceiling, 0, ',', '.') }}</div>
          <span class="rounded-lg bg-bps-green-50 px-2.5 py-1 tabular-nums text-sm font-semibold text-bps-green-700">Realisasi Rp {{ number_format($realization, 0, ',', '.') }}</span>
        </div>
        <div class="mt-1.5 text-xs font-medium text-ink-600">Persentase: {{ number_format($percentage, 2, ',', '.') }}%</div>
        <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-surface-100">
          <div class="h-full rounded-full bg-gradient-to-r from-bps-blue-500 via-bps-green-500 to-bps-green-600 transition-all duration-500" style="width: {{ min(100, max(0, $percentage)) }}%"></div>
        </div>
      </div>
    @endif
  </section>
</x-layouts.portal>
