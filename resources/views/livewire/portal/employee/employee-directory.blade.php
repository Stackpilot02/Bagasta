@php($stats = $this->statistics)
@php($eduLabels = $stats['education']->keys()->toArray())
@php($eduCounts = $stats['education']->values()->toArray())
@php($statusLabels = $stats['employmentStatus']->keys()->toArray())
@php($statusCounts = $stats['employmentStatus']->values()->toArray())

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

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
    });
  </script>
  @endonce

  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="grid w-full grid-cols-1 gap-4 sm:grid-cols-3">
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
            <th class="px-6 py-3.5">Kontak</th>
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
              <td class="px-6 py-4 text-ink-600 font-mono text-xs">{{ $emp->nip }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $emp->team?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $emp->position?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">
                @if($emp->rank || $emp->grade)
                  <span>{{ $emp->rank?->name }} ({{ $emp->grade?->code }})</span>
                @else
                  -
                @endif
              </td>
              <td class="px-6 py-4 text-ink-600 text-xs">
                <div>{{ $emp->email ?? '-' }}</div>
                <div class="text-ink-400">{{ $emp->phone ?? '' }}</div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-400">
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
</div>
