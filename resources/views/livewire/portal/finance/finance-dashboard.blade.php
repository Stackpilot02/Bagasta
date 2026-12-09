<x-portal.module-tabs module-key="keuangan" main-label="Anggaran & Realisasi">
  @if (session('success'))
    <div class="mb-4 rounded-lg border border-success/20 bg-success/10 px-4 py-3 text-sm text-success">
      {{ session('success') }}
    </div>
  @endif

  @if (session('error'))
    <div class="mb-4 rounded-lg border border-danger/20 bg-danger/10 px-4 py-3 text-sm text-danger">
      {{ session('error') }}
    </div>
  @endif

  <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
      <label for="selectedYear" class="text-sm font-medium text-ink-700">Tahun Anggaran</label>
      <select
        id="selectedYear"
        wire:model.live="selectedYear"
        class="rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
      >
        @forelse ($years as $year)
          <option value="{{ $year }}">{{ $year }}</option>
        @empty
          <option value="{{ $selectedYear }}">{{ $selectedYear }}</option>
        @endforelse
      </select>
    </div>

    <div class="flex items-center gap-2">
      <button
        type="button"
        wire:click="refreshSummary"
        class="inline-flex items-center gap-2 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100"
      >
        <x-heroicon-o-arrow-path class="h-4 w-4" /> Muat Ulang
      </button>

      @can('keuangan.manage')
        <button
          type="button"
          wire:click="openRevisionModal"
          class="inline-flex items-center gap-2 rounded-xl bg-bps-orange-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-bps-orange-700"
        >
          <x-heroicon-o-pencil-square class="h-4 w-4" /> Tambah Revisi
        </button>

        <button
          type="button"
          wire:click="openRealizationModal"
          class="inline-flex items-center gap-2 rounded-xl bg-bps-green-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-bps-green-700"
        >
          <x-heroicon-o-banknotes class="h-4 w-4" /> Tambah Realisasi
        </button>
      @endcan
    </div>
  </div>

  <div class="relative">
    <div wire:loading.flex wire:target="selectedYear, refreshSummary" class="absolute inset-0 z-20 items-center justify-center bg-white/70 backdrop-blur-[1px] rounded-2xl min-h-[300px]">
      <div class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-medium text-ink-700 shadow-md border border-border-200">
        <svg class="h-4 w-4 animate-spin text-primary-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
        <span>Memuat data anggaran...</span>
      </div>
    </div>

    @if (! $summary)
      <div class="rounded-2xl border border-dashed border-border-200 bg-surface-100 p-8 text-center text-sm text-ink-500">
        Belum ada data anggaran untuk tahun {{ $selectedYear }}. Hubungi admin keuangan untuk mengisi data awal.
      </div>
    @else
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
      <section class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-gradient-to-br from-bps-blue-50/70 via-white to-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-bps-blue-600"></div>
        <div class="flex items-center justify-between">
          <p class="text-sm font-semibold text-ink-600">Pagu Awal</p>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-blue-100 text-bps-blue-600">
            <x-heroicon-o-document-currency-dollar class="h-4 w-4" />
          </span>
        </div>
        <p class="mt-2 font-mono text-xl font-extrabold tabular-nums text-bps-blue-700">Rp {{ number_format($summary['initial_ceiling'], 2, ',', '.') }}</p>
      </section>

      <section class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-gradient-to-br from-bps-blue-50/70 via-white to-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-bps-blue-500"></div>
        <div class="flex items-center justify-between">
          <p class="text-sm font-semibold text-ink-600">Pagu Setelah Revisi</p>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-blue-100 text-bps-blue-600">
            <x-heroicon-o-arrow-path-rounded-square class="h-4 w-4" />
          </span>
        </div>
        <p class="mt-2 font-mono text-xl font-extrabold tabular-nums text-bps-blue-700">Rp {{ number_format($summary['current_ceiling'], 2, ',', '.') }}</p>
        @if ($faPeriodLabel)
          <p class="mt-1.5 inline-flex rounded-full bg-bps-green-50 px-2.5 py-0.5 text-xs font-semibold text-bps-green-700">FA {{ $faPeriodLabel }}</p>
          <p class="mt-1 text-[11px] text-ink-500">Lock: Rp {{ number_format($summary['fa_lock'], 0, ',', '.') }} · Periode Lalu: Rp {{ number_format($summary['fa_realisasi_lalu'], 0, ',', '.') }} · Periode Ini: Rp {{ number_format($summary['fa_realisasi_ini'], 0, ',', '.') }}</p>
        @else
          <p class="mt-1.5 inline-flex rounded-full bg-bps-blue-50 px-2.5 py-0.5 text-xs font-semibold text-bps-blue-700">Revisi ke-{{ $summary['latest_revision_number'] ?? '-' }}</p>
        @endif
      </section>

      <section class="relative overflow-hidden rounded-2xl border border-bps-green-500/20 bg-gradient-to-br from-bps-green-50/70 via-white to-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-bps-green-600"></div>
        <div class="flex items-center justify-between">
          <p class="text-sm font-semibold text-ink-600">Realisasi</p>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-green-100 text-bps-green-600">
            <x-heroicon-o-banknotes class="h-4 w-4" />
          </span>
        </div>
        <p class="mt-2 font-mono text-xl font-extrabold tabular-nums text-bps-green-700">Rp {{ number_format($summary['total_realizations'], 2, ',', '.') }}</p>
        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-surface-100">
          <div class="h-full rounded-full bg-gradient-to-r from-bps-blue-500 to-bps-green-600 transition-all duration-500" style="--realization-width: {{ min(100.0, (float) $summary['realization_percentage']) }}%; width: var(--realization-width)"></div>
        </div>
        <p class="mt-2 font-mono text-xs font-semibold tabular-nums text-bps-green-700">{{ number_format($summary['realization_percentage'], 2, ',', '.') }}% dari pagu aktif</p>
      </section>

      <section class="relative overflow-hidden rounded-2xl border border-bps-orange-500/20 bg-gradient-to-br from-bps-orange-50/70 via-white to-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-bps-orange-500"></div>
        <div class="flex items-center justify-between">
          <p class="text-sm font-semibold text-ink-600">Sisa Anggaran</p>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-bps-orange-100 text-bps-orange-600">
            <x-heroicon-o-scale class="h-4 w-4" />
          </span>
        </div>
        <p class="mt-2 font-mono text-xl font-extrabold tabular-nums text-bps-orange-700">Rp {{ number_format($summary['remaining_budget'], 2, ',', '.') }}</p>
      </section>
    </div>

    @if ($faChart)
      <section class="relative mt-6 overflow-hidden rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 class="text-base font-semibold text-ink-900">Grafik Realisasi {{ $faPeriodLabel }}</h2>
            <p class="text-xs text-ink-500">Pagu revisi dibanding realisasi kumulatif per kegiatan.</p>
          </div>
          @if ($faChart['alert_count'] > 0)
            <p class="rounded-full bg-danger/10 px-3 py-1 text-xs font-semibold text-danger">{{ $faChart['alert_count'] }} kegiatan memiliki realisasi di bawah 50%</p>
          @endif
        </div>

        @foreach ($faChart['programs'] as $program)
          <div class="mt-4 inline-flex flex-wrap items-center gap-x-4 gap-y-1 rounded-xl border border-bps-green-500/20 bg-bps-green-50/40 px-4 py-2 text-xs text-ink-700">
            <span class="font-semibold text-bps-green-700">{{ $program['code'] }}</span>
            <span>{{ $program['label'] }}</span>
            <span>Pagu Rp {{ number_format($program['pagu'], 0, ',', '.') }}</span>
            <span>Realisasi Rp {{ number_format($program['realisasi'], 0, ',', '.') }}</span>
          </div>
        @endforeach

        <div class="mt-4 h-[360px]">
          <canvas id="faRealizationChart"
            data-labels="{{ htmlspecialchars(json_encode($faChart['labels']), ENT_QUOTES, 'UTF-8') }}"
            data-uraian="{{ htmlspecialchars(json_encode($faChart['uraian']), ENT_QUOTES, 'UTF-8') }}"
            data-pagu="{{ htmlspecialchars(json_encode($faChart['pagu']), ENT_QUOTES, 'UTF-8') }}"
            data-realisasi="{{ htmlspecialchars(json_encode($faChart['realisasi']), ENT_QUOTES, 'UTF-8') }}"
            data-persentase="{{ htmlspecialchars(json_encode($faChart['persentase']), ENT_QUOTES, 'UTF-8') }}"
            data-sisa="{{ htmlspecialchars(json_encode($faChart['sisa']), ENT_QUOTES, 'UTF-8') }}"></canvas>
        </div>
        <p class="mt-3 text-xs italic text-ink-500">untuk melihat detailnya silahkan buka FA detail terbaru</p>
      </section>
    @endif

    <div class="relative mt-6 overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
      <div class="bps-tricolor-bar h-1 w-full"></div>
      <div class="flex border-b border-border-200 bg-surface-100/50 text-sm font-semibold text-ink-600">
        <button
          type="button"
          wire:click="$set('activeTab', 1)"
          class="px-5 py-3.5 transition-colors hover:bg-bps-blue-50/60 {{ $activeTab === 1 ? 'border-b-2 border-bps-blue-600 bg-white text-bps-blue-700' : '' }}"
        >
          Rincian Kegiatan / Akun
        </button>
        <button
          type="button"
          wire:click="$set('activeTab', 2)"
          class="px-5 py-3.5 transition-colors hover:bg-bps-orange-50/60 {{ $activeTab === 2 ? 'border-b-2 border-bps-orange-600 bg-white text-bps-orange-700' : '' }}"
        >
          Riwayat Revisi
        </button>
        <button
          type="button"
          wire:click="$set('activeTab', 3)"
          class="px-5 py-3.5 transition-colors hover:bg-bps-green-50/60 {{ $activeTab === 3 ? 'border-b-2 border-bps-green-600 bg-white text-bps-green-700' : '' }}"
        >
          Riwayat Realisasi
        </button>
        <button
          type="button"
          wire:click="$set('activeTab', 4)"
          class="px-5 py-3.5 transition-colors hover:bg-bps-orange-50/60 {{ $activeTab === 4 ? 'border-b-2 border-bps-orange-600 bg-white text-bps-orange-700' : '' }}"
        >
          Impor FA
        </button>
      </div>

      <div class="p-5 lg:p-6">
        @if ($activeTab === 1)
          @if (count($summary['activity_breakdown']) === 0)
            <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">
              Belum ada alokasi anggaran untuk tahun {{ $selectedYear }}.
            </div>
          @else
            <div class="space-y-4">
              @foreach ($summary['activity_breakdown'] as $activity)
                <div class="rounded-xl border border-border-200 bg-app-bg p-4">
                  <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p class="text-sm font-semibold text-ink-900">{{ $activity['program_code'] }} - {{ $activity['program_name'] ?? '-' }}</p>
                      <p class="text-sm text-ink-700">{{ $activity['activity_code'] }} - {{ $activity['activity_name'] }}</p>
                    </div>
                    <p class="text-sm font-semibold text-ink-900">Rp {{ number_format($activity['total_allocation'], 2, ',', '.') }}</p>
                  </div>

                  @if (count($activity['accounts']) > 0)
                    <div class="mt-3 overflow-x-auto">
                      <table class="min-w-full text-left text-sm text-ink-700">
                        <thead>
                          <tr class="border-b border-border-200 text-xs font-semibold uppercase tracking-wider text-ink-500">
                            <th class="pb-2 pr-4">Kode Akun</th>
                            <th class="pb-2 pr-4">Nama Akun</th>
                            <th class="pb-2 text-right">Total</th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach ($activity['accounts'] as $account)
                            <tr class="border-b border-border-200 last:border-0">
                              <td class="py-2 pr-4">{{ $account['account_code'] }}</td>
                              <td class="py-2 pr-4">{{ $account['account_name'] }}</td>
                              <td class="py-2 text-right">Rp {{ number_format($account['total'], 2, ',', '.') }}</td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                  @endif
                </div>
              @endforeach
            </div>
          @endif
        @endif

        @if ($activeTab === 2)
          @php
            $revisions = \App\Domain\Finance\Models\BudgetYear::where('year', $selectedYear)->first()?->revisions()?->latest('revision_date')->get() ?? collect();
          @endphp

          @if ($revisions->isEmpty())
            <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">
              Belum ada riwayat revisi anggaran untuk tahun {{ $selectedYear }}.
            </div>
          @else
            <div class="overflow-x-auto">
              <table class="min-w-full text-left text-sm text-ink-700">
                <thead>
                  <tr class="border-b border-border-200 text-xs font-semibold uppercase tracking-wider text-ink-500">
                    <th class="pb-2 pr-4">Revisi</th>
                    <th class="pb-2 pr-4">Tanggal</th>
                    <th class="pb-2 pr-4">Judul</th>
                    <th class="pb-2 pr-4 text-right">Sebelum</th>
                    <th class="pb-2 pr-4 text-right">Perubahan</th>
                    <th class="pb-2 pr-4 text-right">Sesudah</th>
                    <th class="pb-2 text-center">Dokumen</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($revisions as $revision)
                    <tr class="border-b border-border-200 last:border-0">
                      <td class="py-2 pr-4 font-medium text-ink-900">{{ $revision->revision_number }}</td>
                      <td class="py-2 pr-4">{{ $revision->revision_date->translatedFormat('d M Y') }}</td>
                      <td class="py-2 pr-4">{{ $revision->title }}</td>
                      <td class="py-2 pr-4 text-right">Rp {{ number_format($revision->amount_before, 2, ',', '.') }}</td>
                      <td class="py-2 pr-4 text-right {{ $revision->amount_change >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $revision->amount_change >= 0 ? '+' : '-' }} Rp {{ number_format(abs($revision->amount_change), 2, ',', '.') }}
                      </td>
                      <td class="py-2 pr-4 text-right">Rp {{ number_format($revision->amount_after, 2, ',', '.') }}</td>
                      <td class="py-2 text-center">
                        @if ($revision->documentFile)
                          <x-portal.file-actions :file="$revision->documentFile" />
                        @else
                          <span class="text-xs text-ink-400">-</span>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        @endif

        @if ($activeTab === 3)
          @php
            $realizations = \App\Domain\Finance\Models\BudgetRealization::query()
              ->with('budgetActivity.program', 'budgetAccount')
              ->where('budget_year_id', \App\Domain\Finance\Models\BudgetYear::where('year', $selectedYear)->value('id') ?? 0)
              ->latest('realization_date')
              ->get();
          @endphp

          @if ($realizations->isEmpty())
            <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">
              Belum ada riwayat realisasi anggaran untuk tahun {{ $selectedYear }}.
            </div>
          @else
            <div class="overflow-x-auto">
              <table class="min-w-full text-left text-sm text-ink-700">
                <thead>
                  <tr class="border-b border-border-200 text-xs font-semibold uppercase tracking-wider text-ink-500">
                    <th class="pb-2 pr-4">Tanggal</th>
                    <th class="pb-2 pr-4">Kegiatan</th>
                    <th class="pb-2 pr-4">Akun</th>
                    <th class="pb-2 pr-4">Sumber</th>
                    <th class="pb-2 text-right">Nominal</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($realizations as $realization)
                    <tr class="border-b border-border-200 last:border-0">
                      <td class="py-2 pr-4">{{ $realization->realization_date->translatedFormat('d M Y') }}</td>
                      <td class="py-2 pr-4">{{ $realization->budgetActivity?->code }} - {{ $realization->budgetActivity?->name ?? '-' }}</td>
                      <td class="py-2 pr-4">{{ $realization->budgetAccount?->code ?? '-' }} - {{ $realization->budgetAccount?->name ?? '-' }}</td>
                      <td class="py-2 pr-4">{{ $realization->source ?? '-' }}</td>
                      <td class="py-2 text-right">Rp {{ number_format($realization->amount, 2, ',', '.') }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        @endif

        @if ($activeTab === 4)
          <livewire:portal.finance.fa-import-manager :year="$selectedYear" :key="'fa-import-'.$selectedYear" />
        @endif
      </div>
    </div>
  @endif
  </div>

  @if ($showRevisionModal)
    <div class="relative z-50" x-data="{ open: true }" x-show="open" x-cloak>
      <div class="fixed inset-0 bg-ink-900/40" @click="$wire.set('showRevisionModal', false)"></div>
      <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-xl rounded-2xl border border-border-200 bg-white shadow-sm">
          <div class="flex items-center justify-between border-b border-border-200 px-5 py-4">
            <h3 class="text-base font-semibold text-ink-900">Tambah Revisi Anggaran</h3>
            <button type="button" class="rounded-lg p-1 text-ink-500 hover:bg-surface-100" @click="$wire.set('showRevisionModal', false)">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="submitRevision" class="space-y-4 p-5">
            <div>
              <label for="revisionActivityId" class="mb-1 block text-sm font-medium text-ink-700">Kegiatan</label>
              <select
                id="revisionActivityId"
                wire:model="revisionActivityId"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              >
                <option value="">Pilih kegiatan</option>
                @foreach ($activities as $item)
                  <option value="{{ $item['id'] }}">{{ $item['code'] }} - {{ $item['name'] }}</option>
                @endforeach
              </select>
              @error('revisionActivityId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label for="revisionAccountId" class="mb-1 block text-sm font-medium text-ink-700">Akun (opsional)</label>
              <select
                id="revisionAccountId"
                wire:model="revisionAccountId"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              >
                <option value="">Tanpa akun</option>
                @foreach ($accounts as $item)
                  <option value="{{ $item['id'] }}">{{ $item['code'] }} - {{ $item['name'] }}</option>
                @endforeach
              </select>
              @error('revisionAccountId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label for="revisionDate" class="mb-1 block text-sm font-medium text-ink-700">Tanggal Revisi</label>
                <input
                  id="revisionDate"
                  type="date"
                  wire:model="revisionDate"
                  class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                />
                @error('revisionDate') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>

              <div>
                <label for="revisionAmount" class="mb-1 block text-sm font-medium text-ink-700">Nominal Perubahan (Rp)</label>
                <input
                  id="revisionAmount"
                  type="number"
                  step="0.01"
                  min="0.01"
                  wire:model="revisionAmount"
                  class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                />
                @error('revisionAmount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label for="revisionTitle" class="mb-1 block text-sm font-medium text-ink-700">Judul Revisi</label>
              <input
                id="revisionTitle"
                type="text"
                wire:model="revisionTitle"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              />
              @error('revisionTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label for="revisionDescription" class="mb-1 block text-sm font-medium text-ink-700">Keterangan</label>
              <textarea
                id="revisionDescription"
                rows="3"
                wire:model="revisionDescription"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              ></textarea>
              @error('revisionDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label for="revisionExternalUrl" class="mb-1 block text-sm font-medium text-ink-700">Tautan Dokumen (opsional)</label>
              <input
                id="revisionExternalUrl"
                type="url"
                wire:model="revisionExternalUrl"
                placeholder="https://..."
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800"
              />
              @error('revisionExternalUrl') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label for="revisionDocument" class="mb-1 block text-sm font-medium text-ink-700">Dokumen Pendukung</label>
              <input
                id="revisionDocument"
                type="file"
                wire:model="revisionDocument"
                accept=".pdf,.doc,.docx,.xls,.xlsx"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800"
              />
              <div wire:loading wire:target="revisionDocument" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
              <p class="mt-1 text-xs text-ink-400">Opsional, format PDF/Word/Excel maksimal 10 MB.</p>
              @error('revisionDocument') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
              <button type="button" class="rounded-lg border border-border-200 bg-white px-3.5 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100" @click="$wire.set('showRevisionModal', false)">
                Batal
              </button>
              <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">
                Simpan Revisi
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if ($showRealizationModal)
    <div class="relative z-50" x-data="{ open: true }" x-show="open" x-cloak>
      <div class="fixed inset-0 bg-ink-900/40" @click="$wire.set('showRealizationModal', false)"></div>
      <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-xl rounded-2xl border border-border-200 bg-white shadow-sm">
          <div class="flex items-center justify-between border-b border-border-200 px-5 py-4">
            <h3 class="text-base font-semibold text-ink-900">Tambah Realisasi Anggaran</h3>
            <button type="button" class="rounded-lg p-1 text-ink-500 hover:bg-surface-100" @click="$wire.set('showRealizationModal', false)">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="submitRealization" class="space-y-4 p-5">
            <div>
              <label for="realizationActivityId" class="mb-1 block text-sm font-medium text-ink-700">Kegiatan</label>
              <select
                id="realizationActivityId"
                wire:model="realizationActivityId"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              >
                <option value="">Pilih kegiatan</option>
                @foreach ($activities as $item)
                  <option value="{{ $item['id'] }}">{{ $item['code'] }} - {{ $item['name'] }}</option>
                @endforeach
              </select>
              @error('realizationActivityId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label for="realizationAccountId" class="mb-1 block text-sm font-medium text-ink-700">Akun (opsional)</label>
              <select
                id="realizationAccountId"
                wire:model="realizationAccountId"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              >
                <option value="">Tanpa akun</option>
                @foreach ($accounts as $item)
                  <option value="{{ $item['id'] }}">{{ $item['code'] }} - {{ $item['name'] }}</option>
                @endforeach
              </select>
              @error('realizationAccountId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label for="realizationDate" class="mb-1 block text-sm font-medium text-ink-700">Tanggal Realisasi</label>
                <input
                  id="realizationDate"
                  type="date"
                  wire:model="realizationDate"
                  class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                />
                @error('realizationDate') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>

              <div>
                <label for="realizationAmount" class="mb-1 block text-sm font-medium text-ink-700">Nominal Realisasi (Rp)</label>
                <input
                  id="realizationAmount"
                  type="number"
                  step="0.01"
                  min="0.01"
                  wire:model="realizationAmount"
                  class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                />
                @error('realizationAmount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label for="realizationSource" class="mb-1 block text-sm font-medium text-ink-700">Sumber / Referensi</label>
              <input
                id="realizationSource"
                type="text"
                wire:model="realizationSource"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              />
              @error('realizationSource') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label for="realizationNotes" class="mb-1 block text-sm font-medium text-ink-700">Catatan</label>
              <textarea
                id="realizationNotes"
                rows="3"
                wire:model="realizationNotes"
                class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
              ></textarea>
              @error('realizationNotes') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
              <button type="button" class="rounded-lg border border-border-200 bg-white px-3.5 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100" @click="$wire.set('showRealizationModal', false)">
                Batal
              </button>
              <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">
                Simpan Realisasi
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @once
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        function read(el, key) {
          try { return JSON.parse(el.dataset[key] || '[]'); } catch (error) { return []; }
        }

        function renderFaChart() {
          var el = document.getElementById('faRealizationChart');
          if (!el || typeof Chart === 'undefined') return;
          if (window.faRealizationChartInstance) window.faRealizationChartInstance.destroy();

          var labels = read(el, 'labels');
          var uraian = read(el, 'uraian');
          var persentase = read(el, 'persentase');
          var sisa = read(el, 'sisa');

          window.faRealizationChartInstance = new Chart(el, {
            type: 'bar',
            data: {
              labels: labels,
              datasets: [
                { label: 'Pagu Revisi', data: read(el, 'pagu'), backgroundColor: '#0284c7', borderRadius: 4 },
                { label: 'Realisasi s.d. Periode', data: read(el, 'realisasi'), backgroundColor: '#059669', borderRadius: 4 }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              scales: {
                x: { ticks: { maxRotation: 60, minRotation: 45, font: { size: 10 } } },
                y: { beginAtZero: true }
              },
              plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                  callbacks: {
                    title: function (items) { return labels[items[0].dataIndex] + ' — ' + (uraian[items[0].dataIndex] || ''); },
                    label: function (ctx) { return ctx.dataset.label + ': Rp ' + Number(ctx.raw).toLocaleString('id-ID'); },
                    afterBody: function (items) {
                      var i = items[0].dataIndex;
                      return ['Realisasi: ' + Number(persentase[i]).toFixed(2) + '%', 'Sisa: Rp ' + Number(sisa[i]).toLocaleString('id-ID')];
                    }
                  }
                }
              }
            }
          });
        }

        renderFaChart();
        document.addEventListener('livewire:init', function () {
          Livewire.hook('morphed', function () { renderFaChart(); });
        });
      });
    </script>
  @endonce
</x-portal.module-tabs>
