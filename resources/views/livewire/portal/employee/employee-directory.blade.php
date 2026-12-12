@php($stats = $this->statistics)
@php($eduLabels = $stats['education']->keys()->toArray())
@php($eduCounts = $stats['education']->values()->toArray())
@php($statusLabels = $stats['employmentStatus']->keys()->toArray())
@php($statusCounts = $stats['employmentStatus']->values()->toArray())
@php($gradeLabels = $stats['gradeDistribution']->keys()->toArray())
@php($gradeCounts = $stats['gradeDistribution']->values()->toArray())
@php($retirementLabels = $stats['retirementProjection']->keys()->toArray())
@php($retirementCounts = $stats['retirementProjection']->values()->toArray())
@php($ageLabels = $stats['ageGroups']->keys()->toArray())
@php($ageCounts = $stats['ageGroups']->values()->toArray())
@php($serviceLabels = $stats['serviceGroups']->keys()->toArray())
@php($serviceCounts = $stats['serviceGroups']->values()->toArray())

<x-portal.module-tabs module-key="kepegawaian" main-label="Data Pegawai">
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>

<div class="space-y-6">
  <div class="grid gap-4 sm:grid-cols-3">
    <div class="relative overflow-hidden rounded-2xl p-5 text-white shadow-sm" style="background-color: #0f4c5c">
      <div class="relative z-10">
        <p class="text-sm font-medium text-white/80">Total Pegawai Aktif</p>
        <p class="mt-2 text-4xl font-bold text-white">{{ $stats['total'] }}</p>
        <p class="mt-1 text-xs text-white/60">BPS Kabupaten Padang Lawas</p>
      </div>
      <x-heroicon-o-users class="absolute -bottom-4 -right-4 h-28 w-28 text-white/5" />
    </div>
    <div class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5 shadow-sm">
      <div class="flex items-center justify-between">
        <div><p class="text-sm font-medium text-blue-700">Laki-laki</p><p class="mt-2 text-3xl font-bold text-blue-900">{{ $stats['male'] }}</p></div>
        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-blue-600"><x-heroicon-o-user class="h-6 w-6" /></div>
      </div>
      <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-blue-100"><div class="h-full rounded-full bg-blue-500 transition-all duration-700" style="width: {{ $stats['malePercentage'] }}%"></div></div>
      <p class="mt-2 text-xs font-medium text-blue-600">{{ $stats['malePercentage'] }}% dari total pegawai</p>
    </div>
    <div class="rounded-2xl border border-fuchsia-100 bg-gradient-to-br from-fuchsia-50 to-white p-5 shadow-sm">
      <div class="flex items-center justify-between">
        <div><p class="text-sm font-medium text-fuchsia-700">Perempuan</p><p class="mt-2 text-3xl font-bold text-fuchsia-900">{{ $stats['female'] }}</p></div>
        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-fuchsia-100 text-fuchsia-600"><x-heroicon-o-user class="h-6 w-6" /></div>
      </div>
      <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-fuchsia-100"><div class="h-full rounded-full bg-fuchsia-500 transition-all duration-700" style="width: {{ $stats['femalePercentage'] }}%"></div></div>
      <p class="mt-2 text-xs font-medium text-fuchsia-600">{{ $stats['femalePercentage'] }}% dari total pegawai</p>
    </div>
  </div>

  <div class="grid gap-6 lg:grid-cols-5">
    <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:col-span-3">
      <div class="mb-4"><h2 class="font-bold text-ink-900">Tingkat Pendidikan</h2><p class="mt-1 text-xs text-ink-500">Distribusi pendidikan terakhir pegawai aktif</p></div>
      <div style="height: {{ max(280, count($eduLabels) * 32 + 40) }}px">
        <canvas id="eduChart"></canvas>
      </div>
    </div>

    <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:col-span-2">
      <div class="mb-4"><h2 class="font-bold text-ink-900">Komposisi Gender</h2><p class="mt-1 text-xs text-ink-500">Perbandingan pegawai aktif</p></div>
      <div class="flex items-center justify-center" style="height: 220px">
        <canvas id="genderChart"></canvas>
      </div>
      <div class="mt-5 grid grid-cols-2 gap-3 text-center text-xs">
        <div class="rounded-xl bg-blue-50 p-3"><span class="mx-auto mb-2 block h-2.5 w-2.5 rounded-full bg-blue-500"></span><span class="font-semibold text-blue-800">Laki-laki</span><span class="mt-1 block text-blue-600">{{ $stats['male'] }} orang</span></div>
        <div class="rounded-xl bg-fuchsia-50 p-3"><span class="mx-auto mb-2 block h-2.5 w-2.5 rounded-full bg-fuchsia-500"></span><span class="font-semibold text-fuchsia-800">Perempuan</span><span class="mt-1 block text-fuchsia-600">{{ $stats['female'] }} orang</span></div>
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm">
    <div class="mb-4"><h2 class="font-bold text-ink-900">Status Kepegawaian</h2><p class="mt-1 text-xs text-ink-500">Distribusi status pegawai aktif</p></div>
    <div style="height: 220px">
      <canvas id="statusChart"></canvas>
    </div>
  </div>

  <section class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm" x-data="{ active: 'grade' }" data-employee-analytics="{{ json_encode(['grade' => ['labels' => $gradeLabels, 'values' => $gradeCounts], 'retirement' => ['labels' => $retirementLabels, 'values' => $retirementCounts], 'age' => ['labels' => $ageLabels, 'values' => $ageCounts], 'service' => ['labels' => $serviceLabels, 'values' => $serviceCounts]], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 class="font-bold text-ink-900">Analisis SDM</h2>
        <p class="mt-1 text-xs text-ink-500">Ringkasan golongan dan proyeksi karakteristik pegawai aktif</p>
      </div>
      <div class="flex flex-wrap gap-1 rounded-xl bg-surface-100 p-1" role="tablist" aria-label="Pilih grafik analisis SDM">
        <button type="button" role="tab" :aria-selected="active === 'grade'" @click="active = 'grade'" :class="active === 'grade' ? 'bg-white text-bps-blue-700 shadow-sm' : 'text-ink-500 hover:text-ink-800'" class="rounded-lg px-3 py-1.5 text-xs font-semibold">Golongan</button>
        <button type="button" role="tab" :aria-selected="active === 'retirement'" @click="active = 'retirement'" :class="active === 'retirement' ? 'bg-white text-bps-blue-700 shadow-sm' : 'text-ink-500 hover:text-ink-800'" class="rounded-lg px-3 py-1.5 text-xs font-semibold">Pensiun</button>
        <button type="button" role="tab" :aria-selected="active === 'age'" @click="active = 'age'" :class="active === 'age' ? 'bg-white text-bps-blue-700 shadow-sm' : 'text-ink-500 hover:text-ink-800'" class="rounded-lg px-3 py-1.5 text-xs font-semibold">Kelompok Usia</button>
        <button type="button" role="tab" :aria-selected="active === 'service'" @click="active = 'service'" :class="active === 'service' ? 'bg-white text-bps-blue-700 shadow-sm' : 'text-ink-500 hover:text-ink-800'" class="rounded-lg px-3 py-1.5 text-xs font-semibold">Masa Kerja</button>
      </div>
    </div>
    <div class="relative h-56" role="tabpanel">
      <div x-show="active === 'grade'" class="absolute inset-0" wire:ignore><canvas id="gradeChart"></canvas></div>
      <div x-show="active === 'retirement'" x-cloak class="absolute inset-0" wire:ignore><canvas id="retirementChart"></canvas></div>
      <div x-show="active === 'age'" x-cloak class="absolute inset-0" wire:ignore><canvas id="ageChart"></canvas></div>
      <div x-show="active === 'service'" x-cloak class="absolute inset-0" wire:ignore><canvas id="serviceChart"></canvas></div>
    </div>
  </section>

  @can('pegawai.manage')
    <section class="overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
      <div class="border-b border-border-200 px-5 py-4">
        <h2 class="font-bold text-ink-900">Riwayat Sinkronisasi SIMPEG</h2>
        <p class="mt-1 text-xs text-ink-500">Ringkasan pengambilan data dan record yang perlu diperiksa.</p>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border-200 text-left text-sm">
          <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
            <tr>
              <th class="px-5 py-3">Waktu</th>
              <th class="px-5 py-3">Batch ID</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3">Record</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-200">
            @forelse($this->simpegImports as $import)
              <tr>
                <td class="whitespace-nowrap px-5 py-3 text-ink-600">
                  {{ $import->completed_at?->format('d/m/Y H:i') ?? $import->started_at?->format('d/m/Y H:i') ?? '-' }}
                </td>
                <td class="px-5 py-3 font-mono text-xs text-ink-600">{{ $import->batch_id }}</td>
                <td class="px-5 py-3">
                  @if($import->status === 'completed_with_issues')
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Selesai, perlu pemeriksaan</span>
                  @elseif($import->status === 'completed')
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Selesai</span>
                  @else
                    <span class="rounded-full bg-surface-100 px-2.5 py-1 text-xs font-medium text-ink-600">Sedang diproses</span>
                  @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-ink-600">
                  {{ $import->updated_records }} diperbarui · {{ $import->issue_records }} bermasalah
                </td>
                <td class="px-5 py-3 text-right">
                  @if($import->issue_records > 0)
                    <button type="button" wire:click="viewImportIssues({{ $import->id }})" class="rounded-lg border border-border-200 px-3 py-1.5 text-xs font-medium text-ink-700 transition-colors hover:bg-surface-100">
                      Periksa data
                    </button>
                  @else
                    <span class="text-xs text-ink-400">Tidak ada issue</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-5 py-8 text-center text-sm text-ink-400">Belum ada riwayat sinkronisasi SIMPEG.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($this->selectedImport)
        <div class="border-t border-border-200 bg-surface-100/50 p-5">
          <div class="mb-3 flex items-start justify-between gap-4">
            <div>
              <h3 class="font-semibold text-ink-900">Record yang perlu diperiksa</h3>
              <p class="mt-1 break-all font-mono text-xs text-ink-500">{{ $this->selectedImport->batch_id }}</p>
            </div>
            <button type="button" wire:click="closeImportIssues" class="rounded-lg border border-border-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-100">Tutup</button>
          </div>

          <div class="overflow-x-auto rounded-xl border border-border-200 bg-white">
            <table class="min-w-full divide-y divide-border-200 text-left text-sm">
              <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
                <tr>
                  <th class="px-4 py-2.5">NIP</th>
                  <th class="px-4 py-2.5">Field</th>
                  <th class="px-4 py-2.5">Nilai dari SIMPEG</th>
                  <th class="px-4 py-2.5">Alasan</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-200">
                @forelse($this->selectedImportIssues as $issue)
                  <tr>
                    <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs text-ink-600">{{ $issue->nip ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-ink-700">{{ $issue->field }}</td>
                    <td class="px-4 py-2.5 text-ink-700">{{ $issue->received_value ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-ink-600">{{ $issue->reason }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="px-4 py-6 text-center text-sm text-ink-400">Tidak ada detail issue pada batch ini.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if($this->selectedImportIssues instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="mt-3">{{ $this->selectedImportIssues->links() }}</div>
          @endif
        </div>
      @endif
    </section>
  @endcan

  @once
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      new Chart(document.getElementById('genderChart'), {
        type: 'doughnut',
        data: {
          labels: ['Laki-laki', 'Perempuan'],
          datasets: [{
            data: [{{ $stats['male'] }}, {{ $stats['female'] }}],
            backgroundColor: ['#3b82f6', '#d946ef'],
            borderWidth: 3,
            borderColor: '#ffffff',
            hoverOffset: 8,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '62%',
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#111827',
              titleFont: { size: 13, weight: '600' },
              bodyFont: { size: 12 },
              padding: 12,
              cornerRadius: 10,
              callbacks: {
                label: function(ctx) {
                  var total = ctx.dataset.data.reduce(function(a,b){return a+b;},0);
                  var pct = total ? Math.round(ctx.raw/total*100) : 0;
                  return ' ' + ctx.label + ': ' + ctx.raw + ' orang (' + pct + '%)';
                }
              }
            }
          }
        }
      });

      new Chart(document.getElementById('eduChart'), {
        type: 'bar',
        data: {
          labels: {!! json_encode($eduLabels) !!},
          datasets: [{
            label: 'Jumlah Pegawai',
            data: {!! json_encode($eduCounts) !!},
            backgroundColor: 'rgba(15, 76, 92, 0.8)',
            hoverBackgroundColor: 'rgba(23, 107, 122, 1)',
            borderRadius: 6,
            borderSkipped: false,
            barThickness: 18,
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            x: {
              beginAtZero: true,
              ticks: { stepSize: 1, font: { size: 11 } },
              grid: { color: '#f3f4f6' },
            },
            y: {
              ticks: { font: { size: 11, weight: '500' }, color: '#374151' },
              grid: { display: false },
            }
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#111827',
              titleFont: { size: 13, weight: '600' },
              bodyFont: { size: 12 },
              padding: 12,
              cornerRadius: 10,
              callbacks: {
                label: function(ctx) { return ' ' + ctx.raw + ' pegawai'; }
              }
            }
          }
        }
      });

      var analyticsChartInstances = {};
      var analyticsCharts = [
        { id: 'gradeChart', labels: {!! json_encode($gradeLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, values: {!! json_encode($gradeCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, color: '#0284c7' },
        { id: 'retirementChart', labels: {!! json_encode($retirementLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, values: {!! json_encode($retirementCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, color: '#f97316' },
        { id: 'ageChart', labels: {!! json_encode($ageLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, values: {!! json_encode($ageCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, color: '#059669' },
        { id: 'serviceChart', labels: {!! json_encode($serviceLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, values: {!! json_encode($serviceCounts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, color: '#0066b2' },
      ];

      analyticsCharts.forEach(function (chart) {
        analyticsChartInstances[chart.id] = new Chart(document.getElementById(chart.id), {
          type: 'bar',
          data: {
            labels: chart.labels,
            datasets: [{
              label: 'Jumlah Pegawai',
              data: chart.values,
              backgroundColor: chart.color,
              borderRadius: 7,
              borderSkipped: false,
              barThickness: 24,
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 }, grid: { color: '#f3f4f6' } },
              x: { ticks: { font: { size: 11 } }, grid: { display: false } }
            },
            plugins: {
              legend: { display: false },
              tooltip: { callbacks: { label: function (ctx) { return ' ' + ctx.raw + ' pegawai'; } } }
            }
          }
        });
      });

      new Chart(document.getElementById('statusChart'), {
        type: 'bar',
        data: {
          labels: {!! json_encode($statusLabels) !!},
          datasets: [{
            label: 'Jumlah',
            data: {!! json_encode($statusCounts) !!},
            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
            borderRadius: 8,
            borderSkipped: false,
            barThickness: 40,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: '#f3f4f6' } },
            x: { ticks: { font: { size: 12, weight: '600' } }, grid: { display: false } }
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#111827',
              titleFont: { size: 13, weight: '600' },
              bodyFont: { size: 12 },
              padding: 12,
              cornerRadius: 10,
              callbacks: {
                label: function(ctx) { return ' ' + ctx.raw + ' pegawai'; }
              }
            }
          }
        }
      });

      document.addEventListener('livewire:init', function () {
        Livewire.hook('morphed', function () {
          var analyticsPanel = document.querySelector('[data-employee-analytics]');
          if (!analyticsPanel) return;

          var updatedCharts = JSON.parse(analyticsPanel.dataset.employeeAnalytics);
          analyticsCharts.forEach(function (chart) {
            var updated = updatedCharts[chart.id.replace('Chart', '')];
            var instance = analyticsChartInstances[chart.id];
            if (!updated || !instance) return;

            instance.data.labels = updated.labels;
            instance.data.datasets[0].data = updated.values;
            instance.update();
          });
        });
      });
    });
  </script>
  @endonce

  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="grid w-full grid-cols-1 gap-4 sm:grid-cols-3 flex-1">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-medium text-ink-500">Cari Pegawai (Nama, NIP, Email)</label>
          <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Ketik kata kunci pencarian..." />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Filter Tim</label>
          <select wire:model.live="teamId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua Tim</option>
            @foreach($this->teams as $team)
              <option value="{{ $team->id }}">{{ $team->name }}</option>
            @endforeach
          </select>
        </div>
      </div>
      @can('pegawai.manage')
        <div class="flex items-center">
          <button type="button" wire:click="openSimpegImport" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition-colors">
            <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
            <span>Impor SIMPEG (.xls)</span>
          </button>
        </div>
      @endcan
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-border-200 text-sm text-left">
        <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
          <tr>
            <th class="px-6 py-3.5">Pegawai</th>
            <th class="px-6 py-3.5">NIP</th>
            <th class="px-6 py-3.5">Tim / Unit</th>
            <th class="px-6 py-3.5">Jabatan</th>
            <th class="px-6 py-3.5">Pangkat / Gol.</th>
            <th class="px-6 py-3.5">TMT Pangkat</th>
            <th class="px-6 py-3.5">KGB Berikutnya</th>
            <th class="px-6 py-3.5">Perkiraan Pensiun</th>
            <th class="px-6 py-3.5">Kontak</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @forelse($this->employees as $emp)
            <tr class="hover:bg-surface-100 transition-colors">
              <td class="px-6 py-4 font-medium text-ink-900">
                <div class="flex items-center gap-3">
                  <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 text-xs font-semibold text-primary-700">
                    {{ strtoupper(substr($emp->name, 0, 2)) }}
                  </span>
                  <div>
                    <div class="font-semibold text-ink-900">{{ $emp->name }}</div>
                    <div class="text-xs text-ink-400">{{ $emp->employment_status }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-ink-600 font-mono text-xs">
                <div>{{ $emp->nip }}</div>
                @if($emp->old_nip)
                  <div class="text-[11px] text-ink-400">BPS: {{ $emp->old_nip }}</div>
                @endif
              </td>
              <td class="px-6 py-4 text-ink-700">{{ $emp->team?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $emp->position?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">
                @if($emp->rank || $emp->grade)
                  <span>{{ $emp->rank?->name }} ({{ $emp->grade?->code }})</span>
                @else
                  -
                @endif
              </td>
              <td class="whitespace-nowrap px-6 py-4 text-ink-600">{{ $emp->rank_start_date?->format('d/m/Y') ?? '-' }}</td>
              <td class="whitespace-nowrap px-6 py-4 text-ink-600">{{ $emp->next_salary_review_date?->format('d/m/Y') ?? '-' }}</td>
              <td class="whitespace-nowrap px-6 py-4 text-ink-600">{{ $emp->retirement_date?->format('d/m/Y') ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-600 text-xs">
                <div>{{ $emp->email ?? '-' }}</div>
                <div class="text-ink-400">{{ $emp->phone ?? '' }}</div>
              </td>
              <td class="px-6 py-4 text-right">
                @can('pegawai.manage')
                  <button type="button" wire:click="openDocuments({{ $emp->id }})" class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-2.5 py-1.5 text-xs font-medium text-ink-700 transition-colors hover:bg-surface-100 hover:text-primary-700">
                    <x-heroicon-o-folder-open class="h-3.5 w-3.5" /> Dokumen
                  </button>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="px-6 py-12 text-center text-sm text-ink-400">
                Tidak ada data pegawai yang cocok dengan kriteria pencarian.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="border-t border-border-200 px-6 py-3">
      {{ $this->employees->links() }}
    </div>
  </div>

  @if($showDocuments)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeDocuments">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="flex items-start justify-between gap-4">
            <div>
              <h2 class="text-lg font-semibold text-ink-900">Dokumen Pegawai</h2>
              <p class="mt-1 text-sm text-ink-500">{{ $this->documentEmployee?->name }} &middot; {{ $this->documentEmployee?->nip }}</p>
            </div>
            <button type="button" wire:click="closeDocuments" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-700">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <div class="mt-4 flex items-center justify-between gap-3">
            <p class="text-xs text-ink-500">Dokumen yang sudah diunggah</p>
            @if (! $showDocumentForm)
              <button type="button" wire:click="openDocumentForm" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-700 px-3 py-2 text-xs font-semibold text-white hover:bg-primary-800">
                <x-heroicon-o-plus class="h-4 w-4" /> Tambah Dokumen
              </button>
            @endif
          </div>

          <div class="mt-3 overflow-hidden rounded-xl border border-border-200">
            <table class="min-w-full divide-y divide-border-200 text-sm text-left">
              <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
                <tr>
                  <th class="px-4 py-2.5">Jenis</th>
                  <th class="px-4 py-2.5">Nomor</th>
                  <th class="px-4 py-2.5">Tanggal</th>
                  <th class="px-4 py-2.5">Masa Berlaku</th>
                  <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-200 bg-white">
                @forelse($this->documents as $document)
                  <tr>
                    <td class="px-4 py-2.5 font-medium text-ink-900">{{ $document->document_type }}</td>
                    <td class="px-4 py-2.5 text-ink-600">{{ $document->document_number ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-ink-600">{{ $document->document_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-ink-600">{{ $document->valid_until?->format('d/m/Y') ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <x-portal.file-actions :file="$document->file" />
                        <button type="button" wire:click="editDocument({{ $document->id }})" wire:loading.attr="disabled" wire:target="editDocument({{ $document->id }})" class="rounded-lg border border-border-200 px-2 py-1 text-xs font-medium text-ink-700 hover:bg-surface-100 disabled:opacity-50">Edit</button>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-ink-400">Belum ada dokumen untuk pegawai ini.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @if ($showDocumentForm)
            <form wire:submit="saveDocument" class="mt-5 space-y-3 border-t border-border-200 pt-5">
              <p class="text-sm font-semibold text-ink-900">{{ $editingDocumentId ? 'Edit Dokumen' : 'Tambah Dokumen' }}</p>
              <div class="grid gap-3 sm:grid-cols-2">
                <div>
                  <label for="documentType" class="mb-1 block text-xs font-medium text-ink-500">Jenis Dokumen *</label>
                  <input id="documentType" type="text" wire:model="documentType" placeholder="Contoh: SK, KTP, Ijazah" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                  @error('documentType') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                  <label for="documentNumber" class="mb-1 block text-xs font-medium text-ink-500">Nomor Dokumen</label>
                  <input id="documentNumber" type="text" wire:model="documentNumber" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                  @error('documentNumber') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                  <label for="documentDate" class="mb-1 block text-xs font-medium text-ink-500">Tanggal Dokumen</label>
                  <input id="documentDate" type="date" wire:model="documentDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                  @error('documentDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                  <label for="validUntil" class="mb-1 block text-xs font-medium text-ink-500">Masa Berlaku</label>
                  <input id="validUntil" type="date" wire:model="validUntil" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                  @error('validUntil') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
              </div>
              <div>
                <label for="documentNotes" class="mb-1 block text-xs font-medium text-ink-500">Catatan</label>
                <textarea id="documentNotes" wire:model="documentNotes" rows="2" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
                @error('documentNotes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
              </div>
              @unless ($editingDocumentId)
                <div>
                  <label for="documentExternalUrl" class="mb-1 block text-xs font-medium text-ink-500">Tautan Dokumen (opsional)</label>
                  <input id="documentExternalUrl" type="url" wire:model="documentExternalUrl" placeholder="https://..." class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                  @error('documentExternalUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                  <label for="documentFile" class="mb-1 block text-xs font-medium text-ink-500">Berkas (PDF, JPG, PNG, DOC/DOCX, maks 10 MB) *</label>
                  <input id="documentFile" type="file" wire:model="documentFile" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                  <div wire:loading wire:target="documentFile" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
                  @error('documentFile') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
              @endunless
              <div class="flex items-center justify-end gap-2">
                <button type="button" wire:click="closeDocumentForm" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
                <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">{{ $editingDocumentId ? 'Simpan Perubahan' : 'Simpan Dokumen' }}</button>
              </div>
            </form>
          @endif
        </div>
      </div>
    </div>
  @endif

  @if($showSimpegImport)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeSimpegImport">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="flex items-start justify-between gap-4">
            <div>
              <h2 class="text-lg font-semibold text-ink-900">Impor Data Pegawai SIMPEG</h2>
              <p class="mt-1 text-sm text-ink-500">Unggah berkas hasil ekspor resmi SIMPEG BPS (.xls atau .xlsx) untuk memperbarui data pegawai secara massal.</p>
            </div>
            <button type="button" wire:click="closeSimpegImport" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-700">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="saveSimpegImport" class="mt-5 space-y-4">
            <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4 text-xs text-blue-800 space-y-1">
              <p class="font-semibold text-blue-900">Ketentuan Impor:</p>
              <ul class="list-disc pl-4 space-y-0.5 text-blue-700">
                <li>Gunakan berkas <code class="font-mono bg-blue-100/70 px-1 py-0.5 rounded">Daftar Pegawai_*.xls</code> hasil menu ekspor SIMPEG BPS.</li>
                <li>Pencocokan pegawai dilakukan berdasarkan <strong>NIP 18 digit</strong>.</li>
                <li>Kolom kosong pada berkas tidak akan menghapus data lama di BAGASTA.</li>
                <li>Perkiraan Pensiun (BUP 58 thn) dan KGB Berikutnya dihitung otomatis bila belum terisi.</li>
              </ul>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Berkas Ekspor SIMPEG (.xls, .xlsx, maks 5 MB) *</label>
              <input type="file" wire:model="simpegImportFile" accept=".xls,.xlsx" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm text-ink-800" />
              <div wire:loading wire:target="simpegImportFile" class="mt-1 text-xs text-ink-400">Mengunggah berkas...</div>
              @error('simpegImportFile') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeSimpegImport" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
              <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="saveSimpegImport">Mulai Impor</span>
                <span wire:loading wire:target="saveSimpegImport">Memproses...</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
</x-portal.module-tabs>
