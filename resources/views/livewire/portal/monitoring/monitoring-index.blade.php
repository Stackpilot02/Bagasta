<div class="space-y-6">
  {{-- Header halaman monitoring kepatuhan --}}
  <section class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm lg:p-6">
    <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
    <div class="flex flex-wrap items-start justify-between gap-4 pt-1">
      <div class="flex items-start gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-bps-blue-50 text-bps-blue-700">
          <x-heroicon-o-clipboard-document-check class="h-6 w-6" />
        </span>
        <div>
          <h1 class="text-lg font-bold text-ink-900">Monitoring Kepatuhan</h1>
          <p class="mt-1 max-w-2xl text-sm text-ink-500">Pantau pegawai yang sudah atau belum mengumpulkan dokumen wajib dan jam pelatihan (JP) pada periode terpilih.</p>
        </div>
      </div>

      @if($this->canManage)
        <button type="button" wire:click="openCreateItem"
                class="inline-flex items-center gap-2 rounded-xl bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-bps-blue-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500 focus:ring-offset-2">
          <x-heroicon-o-cog-6-tooth class="h-4 w-4" />
          Kelola Item
        </button>
      @endif
    </div>

    <div class="mt-5 flex flex-wrap items-end gap-3">
      <label class="flex flex-col gap-1 text-xs font-medium text-ink-600">
        Tahun
        <input type="number" min="2000" max="2100" wire:model.live="year"
               class="w-24 rounded-xl border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30" />
      </label>
      @if(! $this->selectedItem || $this->selectedItem->period_type === \App\Domain\Monitoring\Models\MonitoringItem::PERIOD_MONTHLY)
        <label class="flex flex-col gap-1 text-xs font-medium text-ink-600">
          Bulan
          <select wire:model.live="month"
                  class="w-36 rounded-xl border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30">
            @foreach(range(1, 12) as $bulan)
              <option value="{{ $bulan }}">{{ \Carbon\Carbon::create(2026, $bulan, 1)->locale('id')->translatedFormat('F') }}</option>
            @endforeach
          </select>
        </label>
      @endif
    </div>

    @if($items->isNotEmpty())
      <div class="mt-5 flex flex-wrap items-center gap-1.5 rounded-2xl border border-border-200 bg-surface-50 p-1.5" role="tablist" aria-label="Item monitoring">
        @foreach($items as $item)
          <button type="button"
                  role="tab"
                  aria-selected="{{ $itemId === $item->id ? 'true' : 'false' }}"
                  wire:click="$set('itemId', {{ $item->id }})"
                  class="rounded-xl px-4 py-2 text-sm transition-all focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $itemId === $item->id ? 'bg-white font-semibold text-bps-blue-700 shadow-sm ring-1 ring-bps-blue-500/20' : 'font-medium text-ink-600 hover:bg-white/70 hover:text-bps-blue-700' }}">
            {{ $item->name }}
          </button>
        @endforeach
      </div>
    @endif
  </section>

  @if($viewMode === 'detail' && $this->selectedItem?->isNumeric() && $this->pendingSubmissions->isNotEmpty())
    <section class="rounded-2xl border border-bps-orange-500/30 bg-white shadow-sm">
      <div class="flex items-center justify-between gap-3 border-b border-border-200 p-5">
        <div class="flex items-center gap-2">
          <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-bps-orange-50 text-bps-orange-700">
            <x-heroicon-o-clock class="h-4 w-4" />
          </span>
          <div>
            <h2 class="text-sm font-semibold text-ink-900">Usulan Menunggu Verifikasi</h2>
            <p class="text-xs text-ink-500">{{ $this->pendingSubmissions->count() }} usulan belum dihitung ke total JP.</p>
            @error('status') <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p> @enderror
          </div>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border-200 text-sm">
          <thead class="bg-surface-50">
            <tr class="text-left text-[11px] font-semibold uppercase tracking-wide text-ink-500">
              <th class="px-5 py-3">Pegawai</th>
              <th class="px-5 py-3">Kegiatan</th>
              <th class="px-5 py-3">Tanggal</th>
              <th class="px-5 py-3">JP Diajukan</th>
              <th class="px-5 py-3">Bukti</th>
              <th class="px-5 py-3">Nilai Verifikasi</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-200">
            @foreach($this->pendingSubmissions as $submission)
              <tr class="align-top hover:bg-surface-50/60">
                <td class="px-5 py-3">
                  <p class="font-medium text-ink-900">{{ $submission->employee?->name ?? '—' }}</p>
                  <p class="text-xs text-ink-500">NIP {{ $submission->employee?->nip ?? '—' }}</p>
                </td>
                <td class="px-5 py-3 text-ink-700">{{ $submission->title }}</td>
                <td class="px-5 py-3 text-ink-600">{{ $submission->activity_date?->translatedFormat('d M Y') ?? '—' }}</td>
                <td class="px-5 py-3 font-semibold text-ink-900">{{ (float) $submission->value }}</td>
                <td class="px-5 py-3">
                  @if($submission->file)
                    <a href="{{ route('files.download', $submission->file) }}" class="inline-flex items-center gap-1 text-xs text-bps-blue-700 hover:underline">
                      <x-heroicon-o-paper-clip class="h-3.5 w-3.5" />
                      {{ $submission->file->original_name }}
                    </a>
                  @else
                    <span class="text-xs text-ink-400">Tanpa berkas</span>
                  @endif
                </td>
                <td class="px-5 py-3">
                  <input type="number" step="0.01" min="0.01" max="1000"
                         wire:model="verificationValues.{{ $submission->id }}"
                         class="w-24 rounded-lg border border-border-200 px-2.5 py-1.5 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30" />
                  @error("verificationValues.{$submission->id}") <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </td>
                <td class="px-5 py-3">
                  <div class="flex items-center justify-end gap-1">
                    <button type="button" wire:click="approveSubmission({{ $submission->id }})"
                            class="inline-flex items-center gap-1 rounded-lg bg-bps-green-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-bps-green-700">
                      <x-heroicon-o-check class="h-3.5 w-3.5" />
                      Setujui
                    </button>
                    <button type="button" wire:click="openReject({{ $submission->id }})"
                            class="inline-flex items-center gap-1 rounded-lg border border-border-200 px-2.5 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-50">
                      <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
                      Tolak
                    </button>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif

  @if($items->isEmpty())
    <section class="rounded-2xl border border-dashed border-border-200 bg-white p-10 text-center shadow-sm">
      <x-heroicon-o-clipboard-document-list class="mx-auto h-10 w-10 text-ink-300" />
      <p class="mt-3 text-sm font-medium text-ink-600">Belum ada item monitoring.</p>
      <p class="mt-1 text-xs text-ink-500">Item dapat ditambahkan pengelola melalui tombol Kelola Item.</p>
    </section>
  @else
    <section class="rounded-2xl border border-border-200 bg-white shadow-sm">
      <div class="flex flex-wrap items-start justify-between gap-4 border-b border-border-200 p-5 lg:p-6">
        <div class="flex items-start gap-3">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-bps-blue-50 text-bps-blue-700">
            <x-dynamic-component :component="'heroicon-'.$this->selectedItem->safeIcon()" class="h-5 w-5" />
          </span>
          <div>
            <h2 class="text-sm font-semibold text-ink-900">{{ $this->selectedItem->name }}</h2>
            <p class="mt-0.5 text-xs text-ink-500">
              Periode {{ $this->periodLabel }} · Target {{ $this->selectedItem->formattedTarget() }}
              @if($this->selectedItem->description)
                · {{ $this->selectedItem->description }}
              @endif
            </p>
          </div>
        </div>

        <div class="min-w-[220px] rounded-xl border border-border-200 bg-surface-50 p-3">
          <div class="flex items-baseline justify-between">
            <p class="text-xs font-medium text-ink-500">Sudah mengumpulkan</p>
            <p class="text-sm font-bold text-ink-900">{{ $this->displaySummary['done'] }}/{{ $this->displaySummary['total'] }}</p>
          </div>
          <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-white ring-1 ring-border-200">
            <div class="h-full rounded-full bg-bps-green-600 transition-all" style="width: {{ $this->displaySummary['percentage'] }}%"></div>
          </div>
          <p class="mt-1 text-right text-[11px] font-semibold text-ink-600">{{ $this->displaySummary['percentage'] }}%</p>
        </div>
      </div>

      <div class="flex items-center gap-1.5 border-b border-border-200 px-5 py-3 lg:px-6" role="tablist" aria-label="Tampilan monitoring">
        <button type="button" role="tab" aria-selected="{{ $viewMode === 'summary' ? 'true' : 'false' }}" wire:click="showSummary"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $viewMode === 'summary' ? 'bg-bps-blue-50 text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-surface-50' }}">
          Ringkasan
        </button>
        <button type="button" role="tab" aria-selected="{{ $viewMode === 'detail' ? 'true' : 'false' }}" wire:click="showDetail"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $viewMode === 'detail' ? 'bg-bps-blue-50 text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-surface-50' }}">
          Detail Pegawai
        </button>
      </div>

      @if($viewMode === 'detail')
      <div class="flex flex-wrap items-end gap-3 border-b border-border-200 px-5 py-4 lg:px-6">
        <label class="flex flex-col gap-1 text-xs font-medium text-ink-600">
          Tim
          <select wire:model.live="teamId"
                  class="w-44 rounded-xl border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30">
            <option value="">Semua tim</option>
            @foreach($this->teams as $team)
              <option value="{{ $team->id }}">{{ $team->name }}</option>
            @endforeach
          </select>
        </label>
        <label class="flex min-w-[220px] flex-1 flex-col gap-1 text-xs font-medium text-ink-600">
          Cari pegawai
          <input type="search" wire:model.live.debounce.400ms="search" placeholder="Nama atau NIP..."
                 class="w-full rounded-xl border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30" />
        </label>
      </div>

      @if($this->rows->isEmpty())
        <div class="p-10 text-center">
          <x-heroicon-o-user-group class="mx-auto h-10 w-10 text-ink-300" />
          <p class="mt-3 text-sm font-medium text-ink-600">Tidak ada pegawai yang cocok.</p>
          <p class="mt-1 text-xs text-ink-500">Ubah filter tahun, tim, atau kata pencarian.</p>
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-border-200 text-sm">
            <thead class="bg-surface-50">
              <tr class="text-left text-[11px] font-semibold uppercase tracking-wide text-ink-500">
                <th class="px-5 py-3">Pegawai</th>
                <th class="px-5 py-3">Tim</th>
                <th class="px-5 py-3">Status</th>
                @if($this->selectedItem->isDocument())
                <th class="px-5 py-3">Bukti Dokumen</th>
                @endif
                <th class="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-200">
              @foreach($this->rows as $row)
                <tr class="align-top hover:bg-surface-50/60">
                  <td class="px-5 py-3">
                    <p class="font-medium text-ink-900">{{ $row['employee']->name }}</p>
                    <p class="text-xs text-ink-500">NIP {{ $row['employee']->nip }}</p>
                  </td>
                  <td class="px-5 py-3 text-ink-600">{{ $row['employee']->team?->name ?? '—' }}</td>
                  <td class="px-5 py-3">
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $row['done'] ? 'bg-bps-green-50 text-bps-green-700' : 'bg-bps-orange-50 text-bps-orange-700' }}">
                      {{ $row['done'] ? 'Sudah' : 'Belum' }}
                    </span>
                    @if($row['override'])
                      <span class="mt-1 block text-[11px] text-ink-500">Dikoreksi manual</span>
                    @endif
                    @if($this->selectedItem->isNumeric())
                      <p class="mt-1 text-xs text-ink-600">{{ (float) $row['value'] }} / {{ (float) $this->selectedItem->target_value }} {{ $this->selectedItem->unit_label ?? '' }}</p>
                      @if($row['pending_value'] > 0)
                        <p class="text-[11px] text-bps-orange-700">{{ (float) $row['pending_value'] }} menunggu verifikasi</p>
                      @endif
                    @endif
                  </td>
                  @if($this->selectedItem->isDocument())
                    <td class="px-5 py-3">
                      @php
                        $documents = $this->documentMap->get($row['employee']->id) ?? collect();
                      @endphp
                      @if($documents->isEmpty())
                        <p class="text-xs text-ink-400">Belum ada dokumen bertag periode ini.</p>
                      @else
                        <ul class="space-y-1">
                          @foreach($documents as $document)
                            <li class="flex items-center gap-1 text-xs text-ink-700">
                              <x-heroicon-o-paper-clip class="h-3.5 w-3.5 text-ink-400" />
                              @if($document->file)
                                <a href="{{ route('module-documents.download', $document) }}" class="text-bps-blue-700 hover:underline">{{ $document->title }}</a>
                              @elseif($document->external_url)
                                <a href="{{ $document->external_url }}" target="_blank" rel="noopener noreferrer" class="text-bps-blue-700 hover:underline">{{ $document->title }}</a>
                              @else
                                <span>{{ $document->title }}</span>
                              @endif
                            </li>
                          @endforeach
                        </ul>
                      @endif
                      @if($row['override']?->note)
                        <p class="mt-1 text-[11px] italic text-ink-500">Catatan: {{ $row['override']->note }}</p>
                      @endif
                    </td>
                  @endif
                  <td class="px-5 py-3">
                    <div class="flex flex-col items-end gap-1">
                      @if($this->canManage && $this->selectedItem->isDocument())
                        <button type="button" wire:click="openCorrection({{ $row['employee']->id }})"
                                class="inline-flex items-center gap-1 rounded-lg border border-border-200 px-2.5 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-50">
                          <x-heroicon-o-pencil-square class="h-3.5 w-3.5" />
                          Koreksi
                        </button>
                        @if($row['override'])
                          <button type="button" wire:click="clearCorrection({{ $row['employee']->id }})"
                                  class="text-[11px] font-medium text-danger hover:underline">
                            Hapus koreksi
                          </button>
                        @endif
                      @endif
                      @if($this->canManage && $this->selectedItem->isNumeric())
                        <button type="button" wire:click="openEntry({{ $row['employee']->id }})"
                                class="inline-flex items-center gap-1 rounded-lg border border-border-200 px-2.5 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-50">
                          <x-heroicon-o-plus class="h-3.5 w-3.5" />
                          Tambah entri
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
      @else
        @php
          $dash = $this->dashboardData;
          $dashItem = $this->selectedItem;
          $dashUnit = $dashItem->isNumeric() ? ($dashItem->unit_label ?: 'JP') : 'dokumen';
          $formatNumber = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
          $formatCapaian = fn (array $row) => $dashItem->isNumeric()
              ? $formatNumber($row['value']).' '.$dashUnit
              : ((int) $row['value']).' '.$dashUnit;
        @endphp
        <div class="space-y-5 p-5 lg:p-6">
          <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-bps-green-500/20 bg-bps-green-50/40 p-4">
              <p class="text-xs font-semibold text-ink-500">Sudah Mengumpulkan</p>
              <p class="mt-1 text-2xl font-bold text-ink-900">{{ $dash['summary']['done'] }}/{{ $dash['summary']['total'] }}</p>
              <p class="mt-0.5 text-xs font-semibold text-bps-green-700">{{ $dash['summary']['percentage'] }}% pegawai</p>
            </div>
            <div class="rounded-xl border border-bps-orange-500/20 bg-bps-orange-50/40 p-4">
              <p class="text-xs font-semibold text-ink-500">Belum Mengumpulkan</p>
              <p class="mt-1 text-2xl font-bold text-ink-900">{{ $dash['remaining'] }}</p>
              <p class="mt-0.5 text-xs font-semibold text-bps-orange-700">pegawai</p>
            </div>
            @if($dashItem->isNumeric())
              <div class="rounded-xl border border-border-200 bg-surface-50 p-4">
                <p class="text-xs font-semibold text-ink-500">Menunggu Verifikasi</p>
                <p class="mt-1 text-2xl font-bold text-ink-900">{{ $dash['pending_count'] }} usulan</p>
                <p class="mt-0.5 text-xs font-semibold text-ink-600">{{ $formatNumber($dash['pending_value']) }} {{ $dashUnit }} belum dihitung</p>
              </div>
            @else
              <div class="rounded-xl border border-border-200 bg-surface-50 p-4">
                <p class="text-xs font-semibold text-ink-500">Target per Pegawai</p>
                <p class="mt-1 text-2xl font-bold text-ink-900">{{ $dashItem->formattedTarget() }}</p>
                <p class="mt-0.5 text-xs font-semibold text-ink-600">dokumen wajib</p>
              </div>
            @endif
            <div class="rounded-xl border border-bps-blue-500/20 bg-bps-blue-50/40 p-4">
              <p class="text-xs font-semibold text-ink-500">{{ $dashItem->isNumeric() ? 'Total '.$dashUnit.' Terkumpul' : 'Total Dokumen' }}</p>
              <p class="mt-1 text-2xl font-bold text-ink-900">{{ $formatNumber($dash['total_value']) }} {{ $dashUnit }}</p>
              <p class="mt-0.5 text-xs font-semibold text-ink-600">Rata-rata {{ $formatNumber($dash['average_value']) }} {{ $dashUnit }} per pegawai</p>
            </div>
          </div>

          <div>
            <div class="mb-1.5 flex items-baseline justify-between text-xs">
              <span class="font-semibold text-ink-600">Progress Capaian</span>
              <span class="font-bold text-ink-900">{{ $dash['summary']['percentage'] }}%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-100 ring-1 ring-border-200">
              <div class="h-full rounded-full bg-gradient-to-r from-bps-blue-500 to-bps-green-600 transition-all" style="width: {{ min(100, (float) $dash['summary']['percentage']) }}%"></div>
            </div>
          </div>

          <div class="grid gap-4 lg:grid-cols-2">
            @foreach([
              ['title' => 'Pegawai dengan Capaian Terbanyak', 'rows' => $dash['top'], 'bar' => 'bg-bps-green-600'],
              ['title' => 'Pegawai dengan Capaian Terendah', 'rows' => $dash['bottom'], 'bar' => 'bg-bps-orange-500'],
            ] as $panel)
              <div class="rounded-xl border border-border-200 bg-white p-4">
                <h3 class="text-sm font-semibold text-ink-900">{{ $panel['title'] }}</h3>
                <div class="mt-3 space-y-3">
                  @forelse($panel['rows'] as $rankRow)
                    @php
                      $rankTarget = (float) $dashItem->target_value;
                      $rankPct = $rankTarget > 0 ? min(100, (float) $rankRow['value'] / $rankTarget * 100) : 0;
                    @endphp
                    <div>
                      <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                          <p class="truncate text-sm font-semibold text-ink-900">{{ $rankRow['employee']->name }}</p>
                          <p class="truncate text-xs text-ink-500">{{ $rankRow['employee']->team?->name ?? 'Tanpa tim' }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                          <p class="text-sm font-bold text-ink-900">{{ $formatCapaian($rankRow) }}</p>
                          <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $rankRow['done'] ? 'bg-bps-green-50 text-bps-green-700' : 'bg-bps-orange-50 text-bps-orange-700' }}">
                            {{ $rankRow['done'] ? 'Sudah' : 'Belum' }}
                          </span>
                        </div>
                      </div>
                      <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-surface-100">
                        <div class="h-full rounded-full {{ $panel['bar'] }}" style="width: {{ $rankPct }}%"></div>
                      </div>
                    </div>
                  @empty
                    <p class="text-xs text-ink-400">Belum ada pegawai.</p>
                  @endforelse
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif
    </section>
  @endif

  @if($showItemModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeItemModal">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative my-8 w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">{{ $editingItemId ? 'Ubah Item Monitoring' : 'Tambah Item Monitoring' }}</h2>
            <button type="button" wire:click="closeItemModal" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="saveItem" class="space-y-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Nama Item *</label>
              <input type="text" wire:model="formName" maxlength="150" placeholder="Contoh: SKP Bulanan" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('formName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Jenis Item *</label>
                <select wire:model.live="formType" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::TYPE_DOCUMENT }}">Dokumen</option>
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::TYPE_NUMERIC }}">Angka (akumulasi)</option>
                </select>
                @error('formType') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Periode *</label>
                <select wire:model="formPeriodType" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::PERIOD_MONTHLY }}">Bulanan</option>
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::PERIOD_YEARLY }}">Tahunan</option>
                </select>
                @error('formPeriodType') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Target *</label>
                <input type="number" step="0.01" min="0.01" max="1000" wire:model="formTargetValue" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
                @error('formTargetValue') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Satuan</label>
                <input type="text" wire:model="formUnitLabel" maxlength="30" placeholder="Contoh: JP" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('formUnitLabel') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">
                Folder Sumber {{ $formType === \App\Domain\Monitoring\Models\MonitoringItem::TYPE_DOCUMENT ? '*' : '(opsional)' }}
              </label>
              <select wire:model="formSourceFolderId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="">— Tanpa folder sumber —</option>
                @foreach($this->allFolders->groupBy('module_key') as $moduleKey => $folders)
                  <optgroup label="{{ ucfirst($moduleKey) }}">
                    @foreach($folders as $folder)
                      <option value="{{ $folder->id }}">{{ $folder->name }}</option>
                    @endforeach
                  </optgroup>
                @endforeach
              </select>
              <p class="mt-1 text-xs text-ink-500">Dokumen pada folder ini (termasuk subfolder) yang ditandai pegawai dan periode akan otomatis dihitung.</p>
              @error('formSourceFolderId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Ikon (Heroicon) *</label>
                <input type="text" wire:model="formIcon" maxlength="50" placeholder="o-clipboard-document-check" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
                @error('formIcon') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Warna Aksen *</label>
                <select wire:model="formAccent" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="bps-blue">Biru</option>
                  <option value="bps-green">Hijau</option>
                  <option value="bps-orange">Oranye</option>
                </select>
                @error('formAccent') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Deskripsi</label>
              <textarea wire:model="formDescription" rows="2" maxlength="500" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
              @error('formDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 items-end gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Urutan Tampil</label>
                <input type="number" wire:model="formSortOrder" min="0" max="9999" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('formSortOrder') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
                <input type="checkbox" wire:model="formIsActive" class="rounded border-border-300 text-bps-blue-600 focus:ring-bps-blue-500" />
                Aktif
              </label>
            </div>

            <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeItemModal" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-50">Batal</button>
              <button type="submit" class="rounded-lg bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-blue-700">Simpan</button>
            </div>
          </form>

          <div class="mt-6 border-t border-border-200 pt-4">
            <h3 class="text-sm font-semibold text-ink-900">Daftar Item</h3>
            @if($this->allItems->isEmpty())
              <p class="mt-2 text-xs text-ink-500">Belum ada item monitoring.</p>
            @else
              <ul class="mt-3 divide-y divide-border-200">
                @foreach($this->allItems as $item)
                  <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                    <div>
                      <p class="text-sm font-medium text-ink-900">
                        {{ $item->name }}
                        @unless($item->is_active)
                          <span class="ml-1 rounded-full bg-surface-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-500">Nonaktif</span>
                        @endunless
                      </p>
                      <p class="text-xs text-ink-500">
                        {{ $item->isDocument() ? 'Dokumen' : 'Angka' }} · {{ $item->period_type === 'monthly' ? 'Bulanan' : 'Tahunan' }} · Target {{ $item->formattedTarget() }}
                      </p>
                      @if($item->isDocument() && ! $item->source_folder_id)
                        <span class="mt-1 inline-flex rounded-full bg-bps-orange-50 px-2 py-0.5 text-[10px] font-semibold text-bps-orange-700">Folder sumber hilang</span>
                      @endif
                    </div>
                    <div class="flex items-center gap-1">
                      <button type="button" wire:click="openEditItem({{ $item->id }})" class="rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-bps-blue-700" title="Ubah">
                        <x-heroicon-o-pencil-square class="h-4 w-4" />
                      </button>
                      <button type="button" wire:click="toggleItem({{ $item->id }})" class="rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-bps-orange-700" title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                        <x-heroicon-o-eye-slash class="h-4 w-4" />
                      </button>
                      <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="Hapus item ini beserta seluruh data statusnya?" class="rounded-lg p-1.5 text-ink-500 hover:bg-danger/10 hover:text-danger" title="Hapus">
                        <x-heroicon-o-trash class="h-4 w-4" />
                      </button>
                    </div>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif

  @if($showCorrectionModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeCorrection">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">Koreksi Status Manual</h2>
            <button type="button" wire:click="closeCorrection" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="saveCorrection" class="space-y-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Status *</label>
              <select wire:model="correctionStatus" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="done">Sudah</option>
                <option value="pending">Belum</option>
              </select>
              @error('correctionStatus') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Catatan</label>
              <textarea wire:model="correctionNote" rows="3" maxlength="500" placeholder="Contoh: Berkas dikirim via WhatsApp" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
              @error('correctionNote') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeCorrection" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-50">Batal</button>
              <button type="submit" class="rounded-lg bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-blue-700">Simpan Koreksi</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if($showEntryModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeEntry">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">Tambah Entri {{ $this->selectedItem?->unit_label ?? '' }}</h2>
            <button type="button" wire:click="closeEntry" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="saveEntry" class="space-y-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Nama Kegiatan *</label>
              <input type="text" wire:model="entryTitle" maxlength="255" placeholder="Contoh: Workshop Statistik" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('entryTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Jumlah {{ $this->selectedItem?->unit_label ?? 'Nilai' }} *</label>
              <input type="number" step="0.01" min="0.01" max="1000" wire:model="entryValue" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('entryValue') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Catatan</label>
              <textarea wire:model="entryNote" rows="2" maxlength="500" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
              @error('entryNote') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeEntry" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-50">Batal</button>
              <button type="submit" class="rounded-lg bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-blue-700">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if($showRejectModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeReject">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">Tolak Usulan JP</h2>
            <button type="button" wire:click="closeReject" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="rejectSubmission" class="space-y-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Catatan Penolakan *</label>
              <textarea wire:model="rejectNote" rows="3" maxlength="500" placeholder="Jelaskan alasan penolakan agar pegawai dapat memperbaiki bukti." class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required></textarea>
              @error('rejectNote') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeReject" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-50">Batal</button>
              <button type="submit" class="rounded-lg bg-danger px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Tolak Usulan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
