<div class="space-y-5">
  @php
    $activeFilterCount = collect([
      $search !== '',
      $currentFolderId !== null,
      $yearFilter !== null,
      $employeeFilter !== null,
      $typeFilter !== '',
      $uploaderFilter !== null,
    ])->filter()->count();
  @endphp

  @if(! $manageMode)
    {{-- Mode Dokumen-first: semua dokumen modul dengan panel facet --}}
    <div class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm">
      <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>

      <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="relative w-full lg:max-w-xl">
          <label for="cari-dokumen-folder" class="sr-only">Cari dokumen</label>
          <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
          <input
            id="cari-dokumen-folder"
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari dokumen, keterangan, pegawai, atau folder..."
            class="w-full rounded-xl border border-border-200 bg-surface-100/70 py-2.5 pl-10 pr-3 text-sm text-ink-800 placeholder:text-ink-400 focus:border-bps-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
          />
        </div>

        @if($this->canManage)
          <div class="flex flex-wrap items-center gap-2.5">
            <button
              type="button"
              wire:click="openManageMode"
              class="inline-flex items-center gap-1.5 rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm font-semibold text-ink-700 transition-colors hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
            >
              <x-heroicon-o-folder class="h-4 w-4 text-bps-orange-600" />
              <span>Kelola Folder</span>
            </button>
            <button
              type="button"
              wire:click="openUploadDocument({{ $currentFolderId ?? 'null' }})"
              class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-bps-blue-600 to-bps-green-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition-all hover:from-bps-blue-700 hover:to-bps-green-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
            >
              <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
              <span>Upload Dokumen</span>
            </button>
          </div>
        @endif
      </div>

      @if($activeFilterCount > 0)
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border-200/70 pt-4">
          <span class="text-xs font-semibold text-ink-500">Filter aktif:</span>

          @if($currentFolderId !== null && isset($browser['folder_paths'][$currentFolderId]))
            <button type="button" wire:click="enterFolder(null)" class="inline-flex items-center gap-1 rounded-full border border-bps-blue-500/25 bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100">
              Folder: {{ $browser['folder_paths'][$currentFolderId] }}
              <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
            </button>
          @endif

          @if($yearFilter !== null)
            <button type="button" wire:click="$set('yearFilter', null)" class="inline-flex items-center gap-1 rounded-full border border-bps-blue-500/25 bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100">
              Tahun: {{ $yearFilter }}
              <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
            </button>
          @endif

          @if($employeeFilter !== null)
            @php
              $namaPegawaiAktif = collect($browser['employees'])->firstWhere('id', $employeeFilter)['name'] ?? 'Pegawai';
            @endphp
            <button type="button" wire:click="$set('employeeFilter', null)" class="inline-flex items-center gap-1 rounded-full border border-bps-blue-500/25 bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100">
              Pegawai: {{ $namaPegawaiAktif }}
              <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
            </button>
          @endif

          @if($typeFilter !== '')
            <button type="button" wire:click="$set('typeFilter', '')" class="inline-flex items-center gap-1 rounded-full border border-bps-blue-500/25 bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100">
              Tipe: {{ $browser['types'][$typeFilter]['label'] ?? ucfirst($typeFilter) }}
              <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
            </button>
          @endif

          @if($uploaderFilter !== null)
            @php
              $namaPengunggahAktif = collect($browser['uploaders'])->firstWhere('id', $uploaderFilter)['name'] ?? 'Pengunggah';
            @endphp
            <button type="button" wire:click="$set('uploaderFilter', null)" class="inline-flex items-center gap-1 rounded-full border border-bps-blue-500/25 bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100">
              Pengunggah: {{ $namaPengunggahAktif }}
              <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
            </button>
          @endif

          @if($search !== '')
            <button type="button" wire:click="$set('search', '')" class="inline-flex items-center gap-1 rounded-full border border-bps-blue-500/25 bg-bps-blue-50 px-2.5 py-1 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100">
              Pencarian: "{{ $search }}"
              <x-heroicon-o-x-mark class="h-3.5 w-3.5" />
            </button>
          @endif

          <button type="button" wire:click="clearFilters" class="ml-auto text-xs font-semibold text-danger hover:underline focus:outline-none focus:ring-2 focus:ring-danger/30">
            Hapus semua
          </button>
        </div>
      @endif
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <p class="text-sm font-medium text-ink-600">Menampilkan {{ $browser['total'] }} dari {{ $browser['module_total'] }} dokumen</p>
      <label class="inline-flex items-center gap-2 text-xs font-medium text-ink-500">
        Urutkan
        <select wire:model.live="sort" class="rounded-xl border border-border-200 bg-white px-3 py-1.5 text-xs font-semibold text-ink-800 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20">
          <option value="newest">Terbaru</option>
          <option value="oldest">Terlama</option>
          <option value="title">Judul A–Z</option>
        </select>
      </label>
    </div>

    <div class="grid gap-5 lg:grid-cols-[260px_minmax(0,1fr)]" x-data="{ openFilters: false }">
      <div class="lg:hidden">
        <button
          type="button"
          @click="openFilters = !openFilters"
          aria-controls="folder-filters"
          aria-expanded="false"
          x-bind:aria-expanded="openFilters ? 'true' : 'false'"
          class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-border-200 bg-white px-4 py-2 text-sm font-semibold text-ink-700 shadow-xs hover:bg-surface-100"
        >
          <x-heroicon-o-adjustments-horizontal class="h-4 w-4 text-bps-blue-600" />
          <span>Filter ({{ $activeFilterCount }})</span>
        </button>
      </div>

      <aside
        id="folder-filters"
        class="hidden space-y-4 rounded-2xl border border-border-200 bg-white p-4 shadow-sm lg:sticky lg:top-24 lg:block lg:self-start"
        :style="openFilters ? 'display: block' : null"
      >
        <div class="flex items-center justify-between border-b border-border-200 pb-3">
          <h2 class="text-sm font-bold text-ink-900">Filter Dokumen</h2>
          @if($activeFilterCount > 0)
            <button type="button" wire:click="clearFilters" class="text-xs font-semibold text-bps-blue-700 hover:underline">Reset</button>
          @endif
        </div>

        <section aria-label="Kategori Folder"
                 x-data="bagastaFolderTree('{{ $moduleKey }}', @js($browser['expanded_folder_ids'] ?? []))"
                 x-init="init()"
                 wire:key="folder-tree-{{ $currentFolderId ?? 'all' }}">
          <h3 class="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-ink-500">Kategori Folder</h3>
          @php
            $forcedExpandedIds = collect($browser['folder_path_segments'][$currentFolderId] ?? [])
                ->pluck('id')
                ->slice(0, -1)
                ->values()
                ->all();
          @endphp
          <div class="space-y-0.5">
            <button
              type="button"
              wire:click="enterFolder(null)"
              aria-current="{{ $currentFolderId === null ? 'true' : 'false' }}"
              class="flex w-full items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-left text-xs focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $currentFolderId === null ? 'bg-bps-blue-50 font-semibold text-bps-blue-700' : 'font-medium text-ink-600 hover:bg-surface-100' }}"
            >
              <span class="truncate">Semua folder</span>
              <span class="shrink-0 tabular-nums text-[11px] text-ink-500">{{ $browser['module_total'] }}</span>
            </button>
            @foreach($browser['folder_tree'] ?? [] as $folderItem)
              @php
                $forcedOpen = in_array($folderItem['id'], $forcedExpandedIds, true);
              @endphp
              <div class="folder-tree-row flex items-center gap-1" style="padding-left: {{ 8 + $folderItem['depth'] * 14 }}px">
                @if($folderItem['has_children'] && $forcedOpen)
                  {{-- Folder induk dari folder aktif selalu terbuka agar posisi filter tetap terlihat. --}}
                  <span
                    class="inline-flex h-5 w-5 shrink-0 items-center justify-center text-ink-500"
                    title="Folder induk dari folder aktif selalu terbuka"
                    aria-hidden="true"
                  >
                    <x-heroicon-o-chevron-right class="folder-tree-chevron h-3.5 w-3.5 rotate-90" />
                  </span>
                @elseif($folderItem['has_children'])
                  <button
                    type="button"
                    @click="toggle({{ $folderItem['id'] }})"
                    data-testid="folder-toggle-{{ $folderItem['id'] }}"
                    aria-expanded="{{ $folderItem['expanded'] ? 'true' : 'false' }}"
                    x-bind:aria-expanded="isOpen({{ $folderItem['id'] }}) ? 'true' : 'false'"
                    aria-label="Buka atau tutup folder {{ $folderItem['name'] }}"
                    class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-ink-500 hover:bg-surface-100 hover:text-ink-800 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
                  >
                    <x-heroicon-o-chevron-right class="folder-tree-chevron h-3.5 w-3.5" x-bind:class="isOpen({{ $folderItem['id'] }}) ? 'rotate-90' : ''" />
                  </button>
                @else
                  <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center text-ink-300" aria-hidden="true">
                    <x-heroicon-o-document-text class="h-3 w-3" />
                  </span>
                @endif
                <button
                  type="button"
                  wire:click="enterFolder({{ $folderItem['id'] }})"
                  aria-current="{{ $currentFolderId === $folderItem['id'] ? 'true' : 'false' }}"
                  title="{{ $folderItem['path'] }}"
                  class="flex min-w-0 flex-1 items-center justify-between gap-2 rounded-lg py-1.5 pr-2 text-left text-xs focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $currentFolderId === $folderItem['id'] ? 'bg-bps-blue-50 font-semibold text-bps-blue-700' : 'font-medium text-ink-600 hover:bg-surface-100' }}"
                >
                  <span class="truncate">{{ $folderItem['name'] }}</span>
                  <span class="shrink-0 tabular-nums text-[11px] {{ $folderItem['count'] > 0 ? 'text-ink-500' : 'text-ink-400' }}">{{ $folderItem['count'] }}</span>
                </button>
              </div>
            @endforeach
          </div>
        </section>

        @once
          <style>
            .folder-tree-row { animation: folderTreeReveal .18s ease-out; }
            .folder-tree-chevron { transition: transform .18s ease-out; }
            @keyframes folderTreeReveal {
              from { opacity: 0; transform: translateY(-2px); }
              to { opacity: 1; transform: translateY(0); }
            }
          </style>
        @endonce

        <section aria-label="Tahun Periode">
          <h3 class="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-ink-500">Tahun Periode</h3>
          <div class="space-y-0.5">
            <button
              type="button"
              wire:click="$set('yearFilter', null)"
              aria-pressed="{{ $yearFilter === null ? 'true' : 'false' }}"
              class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-left text-xs focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $yearFilter === null ? 'bg-bps-blue-50 font-semibold text-bps-blue-700' : 'font-medium text-ink-600 hover:bg-surface-100' }}"
            >
              <span>Semua tahun</span>
            </button>
            @foreach($browser['years'] as $tahun => $jumlah)
              <button
                type="button"
                wire:click="$set('yearFilter', {{ $tahun }})"
                aria-pressed="{{ $yearFilter === $tahun ? 'true' : 'false' }}"
                class="flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-left text-xs focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $yearFilter === $tahun ? 'bg-bps-blue-50 font-semibold text-bps-blue-700' : 'font-medium text-ink-600 hover:bg-surface-100' }}"
              >
                <span>{{ $tahun }}</span>
                <span class="tabular-nums text-[11px] text-ink-500">{{ $jumlah }}</span>
              </button>
            @endforeach
          </div>
        </section>

        @if($browser['has_tagged_documents'])
          <section aria-label="Pegawai">
            <label for="filter-pegawai" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wide text-ink-500">Pegawai</label>
            <select
              id="filter-pegawai"
              wire:model.live="employeeFilter"
              class="w-full rounded-xl border border-border-200 bg-white px-2.5 py-2 text-xs font-medium text-ink-800 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
            >
              <option value="">Semua pegawai</option>
              @foreach($browser['employees'] as $pegawai)
                <option value="{{ $pegawai['id'] }}">{{ $pegawai['name'] }} ({{ $pegawai['count'] }})</option>
              @endforeach
            </select>
          </section>
        @endif

        <section aria-label="Tipe Berkas">
          <h3 class="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-ink-500">Tipe Berkas</h3>
          <div class="flex flex-wrap gap-1.5">
            @foreach($browser['types'] as $key => $tipe)
              <button
                type="button"
                wire:click="$set('typeFilter', '{{ $key }}')"
                aria-pressed="{{ $typeFilter === $key ? 'true' : 'false' }}"
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-semibold focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $typeFilter === $key ? 'border-bps-blue-500/40 bg-bps-blue-50 text-bps-blue-700' : 'border-border-200 bg-white text-ink-600 hover:bg-surface-100' }}"
              >
                <span>{{ $tipe['label'] }}</span>
                <span class="tabular-nums text-ink-400">{{ $tipe['count'] }}</span>
              </button>
            @endforeach
          </div>
          @if(count($browser['types']) === 0)
            <p class="text-[11px] text-ink-400">Belum ada berkas.</p>
          @endif
        </section>

        <section aria-label="Pengunggah">
          <label for="filter-pengunggah" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wide text-ink-500">Pengunggah</label>
          <select
            id="filter-pengunggah"
            wire:model.live="uploaderFilter"
            class="w-full rounded-xl border border-border-200 bg-white px-2.5 py-2 text-xs font-medium text-ink-800 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
          >
            <option value="">Semua pengunggah</option>
            @foreach($browser['uploaders'] as $pengunggah)
              <option value="{{ $pengunggah['id'] }}">{{ $pengunggah['name'] }} ({{ $pengunggah['count'] }})</option>
            @endforeach
          </select>
        </section>
      </aside>

      <div class="min-w-0 space-y-4">
        @if($browser['module_total'] === 0)
          <div class="rounded-2xl border border-dashed border-border-300 bg-white p-8 text-center shadow-xs">
            <x-heroicon-o-folder-open class="mx-auto h-10 w-10 text-ink-400" />
            <p class="mt-2 text-sm font-semibold text-ink-700">Belum ada dokumen di modul ini.</p>
            @if($this->canManage)
              <p class="mt-1 text-xs text-ink-500">Klik <strong>Upload Dokumen</strong> untuk menambahkan berkas atau tautan pertama.</p>
            @endif
          </div>
        @elseif($browser['total'] === 0)
          <div class="rounded-2xl border border-dashed border-border-300 bg-white p-8 text-center shadow-xs">
            <x-heroicon-o-magnifying-glass class="mx-auto h-10 w-10 text-ink-300" />
            <p class="mt-2 text-sm font-semibold text-ink-700">Tidak ada dokumen yang cocok dengan filter.</p>
            <button type="button" wire:click="clearFilters" class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-bps-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-bps-blue-700">
              Hapus semua filter
            </button>
          </div>
        @else
          <div class="overflow-x-auto rounded-2xl border border-border-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-border-200 text-left text-sm">
              <thead class="bg-surface-50 text-[11px] font-semibold uppercase tracking-wide text-ink-500">
                <tr>
                  <th class="px-4 py-3">Dokumen</th>
                  <th class="px-4 py-3">Lokasi Folder</th>
                  <th class="px-4 py-3">Tag</th>
                  <th class="px-4 py-3">Diunggah</th>
                  <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-200 bg-white">
                @foreach($browser['documents'] as $doc)
                  @php
                    $pathFolder = $browser['folder_paths'][$doc->module_folder_id] ?? '-';
                    $labelPeriode = $doc->period_year
                        ? ($doc->period_month
                            ? \Carbon\Carbon::create((int) $doc->period_year, (int) $doc->period_month, 1)->locale('id')->translatedFormat('M Y')
                            : (string) $doc->period_year)
                        : null;
                  @endphp
                  <tr wire:key="doc-{{ $doc->id }}" class="align-top transition-colors hover:bg-bps-blue-50/30">
                    <td class="px-4 py-3.5">
                      <div class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold uppercase text-white {{ $doc->file ? 'bg-bps-blue-600' : 'bg-bps-orange-500' }}">
                          {{ $doc->file?->extension ?: 'LINK' }}
                        </span>
                        <div class="min-w-0">
                          <div class="font-semibold text-ink-900">{{ $doc->title }}</div>
                          @if($doc->description)
                            <div class="mt-0.5 line-clamp-2 text-xs text-ink-500">{{ $doc->description }}</div>
                          @endif
                          @if($doc->file)
                            <div class="mt-0.5 font-mono text-[11px] text-ink-400">{{ $doc->file->original_name }}</div>
                          @endif
                        </div>
                      </div>
                    </td>
                    <td class="px-4 py-3.5">
                      @php
                        $segments = $browser['folder_path_segments'][$doc->module_folder_id] ?? [];
                        $hiddenSegments = max(0, count($segments) - 2);
                        $visibleSegments = $hiddenSegments > 0 ? array_slice($segments, -2) : $segments;
                      @endphp
                      <nav class="folder-location-breadcrumb flex max-w-[210px] items-center gap-1 overflow-hidden whitespace-nowrap text-xs sm:max-w-[190px]" title="{{ $pathFolder }}" aria-label="Lokasi folder dokumen">
                        @if($segments === [])
                          <span class="truncate text-ink-400">{{ $pathFolder }}</span>
                        @else
                          <x-heroicon-o-folder class="h-3.5 w-3.5 shrink-0 text-bps-blue-600" />
                          @if($hiddenSegments > 0)
                            {{-- Path panjang diringkas; dua segmen terakhir (folder daun) selalu terlihat. --}}
                            <span class="shrink-0 text-ink-400" title="{{ collect($segments)->take($hiddenSegments)->pluck('name')->implode(' › ') }}" aria-label="{{ $hiddenSegments }} folder sebelumnya">…</span>
                            <span class="shrink-0 text-ink-400" aria-hidden="true">›</span>
                          @endif
                          @foreach($visibleSegments as $segment)
                            <button
                              type="button"
                              wire:click="enterFolder({{ $segment['id'] }})"
                              data-folder-crumb="{{ $segment['id'] }}"
                              title="{{ $segment['name'] }}"
                              class="shrink-0 max-w-[84px] truncate text-left font-medium text-bps-blue-700 hover:underline focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
                            >
                              {{ $segment['name'] }}
                            </button>
                            @if(! $loop->last)
                              <span class="shrink-0 text-ink-400" aria-hidden="true">›</span>
                            @endif
                          @endforeach
                        @endif
                      </nav>
                    </td>
                    <td class="px-4 py-3.5">
                      @if($doc->employee || $labelPeriode)
                        <div class="flex flex-col gap-1">
                          @if($doc->employee)
                            <span class="inline-flex w-fit max-w-[180px] items-center gap-1 truncate rounded-full bg-bps-green-50 px-2 py-0.5 text-[11px] font-semibold text-bps-green-700" title="{{ $doc->employee->name }}">
                              {{ $doc->employee->name }}
                            </span>
                          @endif
                          @if($labelPeriode)
                            <span class="text-[11px] font-medium text-ink-500">Periode {{ $labelPeriode }}</span>
                          @endif
                        </div>
                      @else
                        <span class="text-xs text-ink-400">—</span>
                      @endif
                    </td>
                    <td class="px-4 py-3.5">
                      <div class="text-xs text-ink-600">{{ $doc->created_at?->format('d/m/Y H:i') }}</div>
                      <div class="text-[11px] text-ink-400">{{ $doc->creator?->name ?? $doc->creator?->username ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-3.5">
                      <x-portal.document-actions
                        :document-id="$doc->id"
                        :title="$doc->title"
                        :file="$doc->file"
                        :download-url="route('module-documents.download', $doc)"
                        :external-url="$doc->external_url"
                        :can-manage="$this->canManage"
                      />
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          @if($browser['documents']->hasPages())
            <div>{{ $browser['documents']->links() }}</div>
          @endif
        @endif
      </div>
    </div>
  @else
    {{-- Mode Kelola Folder: breadcrumb, tombol buat folder, kartu folder --}}
    <div class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm">
      <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>

      <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
          <div class="mb-2 flex flex-wrap items-center gap-2">
            <button
              type="button"
              wire:click="closeManageMode"
              class="inline-flex items-center gap-1.5 rounded-lg border border-border-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-ink-700 hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
            >
              <x-heroicon-o-arrow-left class="h-3.5 w-3.5" />
              <span>Kembali ke Daftar Dokumen</span>
            </button>
            <span class="rounded-full bg-bps-orange-50 px-2.5 py-0.5 text-[11px] font-semibold text-bps-orange-700">Mode Kelola Folder</span>
          </div>

          <nav class="flex flex-wrap items-center gap-1.5 text-sm font-medium text-ink-600" aria-label="Breadcrumb Folder">
            <button
              type="button"
              wire:click="enterFolder(null)"
              class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 transition-colors {{ $currentFolderId === null ? 'bg-bps-blue-50 font-bold text-bps-blue-700' : 'hover:bg-surface-100 hover:text-ink-900' }}"
            >
              <x-heroicon-o-folder class="h-4 w-4 text-bps-blue-600" />
              <span>Semua Folder {{ $this->moduleLabel }}</span>
            </button>

            @foreach($this->breadcrumbs as $crumb)
              <span class="text-ink-400">/</span>
              <button
                type="button"
                wire:click="enterFolder({{ $crumb->id }})"
                class="max-w-[240px] truncate rounded-lg px-2 py-1 transition-colors {{ $currentFolderId === $crumb->id ? 'bg-bps-blue-50 font-bold text-bps-blue-700' : 'hover:bg-surface-100 hover:text-ink-900' }}"
                title="{{ $crumb->name }}"
              >
                {{ $crumb->name }}
              </button>
            @endforeach
          </nav>

          @if($this->currentFolder && $this->currentFolder->description)
            <p class="mt-1.5 px-2 text-xs text-ink-500">{{ $this->currentFolder->description }}</p>
          @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <button
            type="button"
            wire:click="openCreateFolder"
            class="inline-flex items-center gap-1.5 rounded-xl border border-bps-blue-500/30 bg-bps-blue-50 px-3.5 py-2 text-sm font-semibold text-bps-blue-700 transition-colors hover:bg-bps-blue-100"
          >
            <x-heroicon-o-folder-plus class="h-4 w-4" />
            <span>{{ $currentFolderId ? 'Subfolder Baru' : 'Folder Baru' }}</span>
          </button>

          <button
            type="button"
            wire:click="openUploadDocument({{ $currentFolderId ?? 'null' }})"
            class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-bps-blue-600 to-bps-green-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition-all hover:from-bps-blue-700 hover:to-bps-green-700"
          >
            <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
            <span>Upload Dokumen</span>
          </button>
        </div>
      </div>
    </div>

    @if($this->folders->isNotEmpty())
      <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($this->folders as $folder)
          <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-border-200 bg-white p-4 shadow-xs transition-all hover:-translate-y-0.5 hover:border-bps-blue-500/40 hover:shadow-md">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-bps-blue-500 via-bps-green-500 to-bps-orange-500 opacity-80"></div>

            <button
              type="button"
              wire:click="enterFolder({{ $folder->id }})"
              class="flex flex-1 items-start gap-3.5 pt-1 text-left focus:outline-none"
            >
              <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-bps-orange-50 text-bps-orange-600 ring-1 ring-bps-orange-500/20 transition-colors group-hover:bg-bps-orange-500 group-hover:text-white">
                <x-heroicon-o-folder class="h-6 w-6" />
              </span>
              <div class="min-w-0 flex-1">
                <h4 class="line-clamp-2 text-sm font-bold text-ink-900 group-hover:text-bps-blue-700">{{ $folder->name }}</h4>
                @if($folder->description)
                  <p class="mt-0.5 line-clamp-1 text-xs text-ink-500">{{ $folder->description }}</p>
                @endif
                <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] font-medium text-ink-500">
                  <span class="inline-flex items-center gap-1 rounded-full bg-bps-blue-50 px-2 py-0.5 text-bps-blue-700">
                    {{ $folder->documents_count }} dokumen
                  </span>
                  @if($folder->children_count > 0)
                    <span class="inline-flex items-center gap-1 rounded-full bg-bps-green-50 px-2 py-0.5 text-bps-green-700">
                      {{ $folder->children_count }} subfolder
                    </span>
                  @endif
                </div>
              </div>
            </button>

            <div class="mt-3 flex items-center justify-end gap-1 border-t border-border-200/70 pt-2.5">
              <button
                type="button"
                wire:click="openUploadDocument({{ $folder->id }})"
                class="inline-flex items-center gap-1 rounded-lg bg-bps-green-50 px-2 py-1 text-xs font-semibold text-bps-green-700 transition-colors hover:bg-bps-green-100"
                title="Upload ke folder ini"
              >
                <x-heroicon-o-arrow-up-tray class="h-3.5 w-3.5" />
                <span>Upload</span>
              </button>
              <button
                type="button"
                wire:click="openEditFolder({{ $folder->id }})"
                class="rounded-lg p-1 text-ink-500 transition-colors hover:bg-surface-100 hover:text-ink-900"
                title="Edit folder"
              >
                <x-heroicon-o-pencil-square class="h-4 w-4" />
                <span class="sr-only">Edit folder</span>
              </button>
              <button
                type="button"
                wire:click="deleteFolder({{ $folder->id }})"
                wire:confirm="Hapus folder '{{ $folder->name }}' beserta seluruh dokumen di dalamnya?"
                class="rounded-lg p-1 text-danger transition-colors hover:bg-red-50"
                title="Hapus folder"
              >
                <x-heroicon-o-trash class="h-4 w-4" />
                <span class="sr-only">Hapus folder</span>
              </button>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @php
      // Mode kelola hanya menampilkan subfolder, sehingga dokumen langsung di folder aktif perlu ditampilkan terpisah.
      $folderDocuments = $this->folderDocuments;
    @endphp

    @if($folderDocuments->isNotEmpty())
      <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h3 class="text-sm font-bold text-ink-900">Dokumen di Folder Ini</h3>
          <p class="mt-0.5 text-xs text-ink-500">
            {{ $folderDocuments->total() }} dokumen langsung di folder
            <strong>{{ $this->currentFolder?->name ?? 'ini' }}</strong>.
            Dokumen di dalam subfolder tampil saat subfolder dibuka.
          </p>
        </div>
      </div>

      <div class="overflow-x-auto rounded-2xl border border-border-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-border-200 text-left text-sm">
          <thead class="bg-surface-50 text-[11px] font-semibold uppercase tracking-wide text-ink-500">
            <tr>
              <th class="px-4 py-3">Dokumen</th>
              <th class="px-4 py-3">Tag</th>
              <th class="px-4 py-3">Diunggah</th>
              <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-200 bg-white">
            @foreach($folderDocuments as $doc)
              @php
                $labelPeriode = $doc->period_year
                    ? ($doc->period_month
                        ? \Carbon\Carbon::create((int) $doc->period_year, (int) $doc->period_month, 1)->locale('id')->translatedFormat('M Y')
                        : (string) $doc->period_year)
                    : null;
              @endphp
              <tr wire:key="manage-doc-{{ $doc->id }}" class="align-top transition-colors hover:bg-bps-blue-50/30">
                <td class="px-4 py-3.5">
                  <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold uppercase text-white {{ $doc->file ? 'bg-bps-blue-600' : 'bg-bps-orange-500' }}">
                      {{ $doc->file?->extension ?: 'LINK' }}
                    </span>
                    <div class="min-w-0">
                      <div class="font-semibold text-ink-900">{{ $doc->title }}</div>
                      @if($doc->description)
                        <div class="mt-0.5 line-clamp-2 text-xs text-ink-500">{{ $doc->description }}</div>
                      @endif
                      @if($doc->file)
                        <div class="mt-0.5 font-mono text-[11px] text-ink-400">{{ $doc->file->original_name }}</div>
                      @endif
                    </div>
                  </div>
                </td>
                <td class="px-4 py-3.5">
                  @if($doc->employee || $labelPeriode)
                    <div class="flex flex-col gap-1">
                      @if($doc->employee)
                        <span class="inline-flex w-fit max-w-[180px] items-center gap-1 truncate rounded-full bg-bps-green-50 px-2 py-0.5 text-[11px] font-semibold text-bps-green-700" title="{{ $doc->employee->name }}">
                          {{ $doc->employee->name }}
                        </span>
                      @endif
                      @if($labelPeriode)
                        <span class="text-[11px] font-medium text-ink-500">Periode {{ $labelPeriode }}</span>
                      @endif
                    </div>
                  @else
                    <span class="text-xs text-ink-400">—</span>
                  @endif
                </td>
                <td class="px-4 py-3.5">
                  <div class="text-xs text-ink-600">{{ $doc->created_at?->format('d/m/Y H:i') }}</div>
                  <div class="text-[11px] text-ink-400">{{ $doc->creator?->name ?? $doc->creator?->username ?? '-' }}</div>
                </td>
                <td class="px-4 py-3.5">
                  <x-portal.document-actions
                    :document-id="$doc->id"
                    :title="$doc->title"
                    :file="$doc->file"
                    :download-url="route('module-documents.download', $doc)"
                    :external-url="$doc->external_url"
                    :can-manage="$this->canManage"
                  />
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if($folderDocuments->hasPages())
        <div>{{ $folderDocuments->links() }}</div>
      @endif
    @endif

    @if($this->folders->isEmpty() && $folderDocuments->isEmpty())
      @if($currentFolderId === null)
        <div class="rounded-2xl border border-dashed border-border-300 bg-white p-8 text-center">
          <x-heroicon-o-folder-open class="mx-auto h-10 w-10 text-ink-400" />
          <p class="mt-2 text-sm font-semibold text-ink-700">Belum ada folder dokumen pada menu ini.</p>
          <p class="mt-1 text-xs text-ink-500">Klik tombol <strong>Folder Baru</strong> untuk mulai mengelompokkan dokumen.</p>
        </div>
      @else
        <div class="rounded-2xl border border-dashed border-border-300 bg-white p-8 text-center">
          <x-heroicon-o-folder-open class="mx-auto h-10 w-10 text-ink-400" />
          <p class="mt-2 text-sm font-semibold text-ink-700">Folder ini masih kosong.</p>
          <p class="mt-1 text-xs text-ink-500">Klik <strong>Subfolder Baru</strong> atau <strong>Upload Dokumen</strong> untuk menambah isi folder.</p>
        </div>
      @endif
    @endif
  @endif

  {{-- Modal Buat / Edit Folder --}}
  @if($showFolderModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-xs" wire:click.self="closeFolderModal">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
          <h3 class="text-lg font-bold text-ink-900">
            {{ $editingFolderId ? 'Edit Folder' : ($currentFolderId ? 'Tambah Subfolder Baru' : 'Tambah Folder Baru') }}
          </h3>

          <form wire:submit="saveFolder" class="mt-4 space-y-4">
            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Nama Folder *</label>
              <input
                type="text"
                wire:model="folderName"
                placeholder="Contoh: Dokumen Lelang 2026"
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                required
              />
              @error('folderName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Keterangan (Opsional)</label>
              <textarea
                wire:model="folderDescription"
                rows="2"
                placeholder="Deskripsi singkat isi folder..."
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
              ></textarea>
              @error('folderDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2.5 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeFolderModal" class="rounded-xl border border-border-200 px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-surface-100">
                Batal
              </button>
              <button type="submit" class="rounded-xl bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-blue-700">
                Simpan Folder
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal Upload / Edit Dokumen --}}
  @if($showDocumentModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-xs" wire:click.self="closeDocumentModal">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
          <h3 class="text-lg font-bold text-ink-900">
            {{ $editingDocumentId ? 'Edit Dokumen' : 'Upload Dokumen / Tambah Tautan' }}
          </h3>

          <form wire:submit="saveDocument" class="mt-4 space-y-4">
            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Folder Tujuan *</label>
              <select
                wire:model.live="targetFolderId"
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                required
              >
                <option value="">-- Pilih Folder --</option>
                @foreach($this->allModuleFolders as $folderOption)
                  <option value="{{ $folderOption->id }}">{{ $folderOption->name }}</option>
                @endforeach
              </select>
              @error('targetFolderId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            @if($this->monitoringTagMode !== null)
              <div class="rounded-xl border border-bps-blue-500/20 bg-bps-blue-50/50 p-3">
                <p class="text-xs text-ink-600">Dokumen ini terhubung ke monitoring. Lengkapi pegawai dan periode agar status otomatis terhitung.</p>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-ink-700">Pegawai *</label>
                    <select
                      wire:model="documentEmployeeId"
                      class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                    >
                      <option value="">-- Pilih Pegawai --</option>
                      @foreach($this->employeeOptions as $pegawai)
                        <option value="{{ $pegawai->id }}">{{ $pegawai->name }} — {{ $pegawai->nip }}</option>
                      @endforeach
                    </select>
                    @error('documentEmployeeId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                  </div>

                  <div>
                    <label class="mb-1 block text-xs font-semibold text-ink-700">Tahun Periode *</label>
                    <input
                      type="number"
                      min="2000"
                      max="2100"
                      wire:model="documentPeriodYear"
                      placeholder="{{ now()->timezone('Asia/Jakarta')->format('Y') }}"
                      class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                    />
                    @error('documentPeriodYear') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                  </div>

                  @if($this->monitoringTagMode === \App\Domain\Monitoring\Models\MonitoringItem::PERIOD_MONTHLY)
                    <div>
                      <label class="mb-1 block text-xs font-semibold text-ink-700">Bulan Periode *</label>
                      <select
                        wire:model="documentPeriodMonth"
                        class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                      >
                        <option value="">-- Pilih Bulan --</option>
                        @foreach(range(1, 12) as $bulan)
                          <option value="{{ $bulan }}">{{ \Carbon\Carbon::create(2026, $bulan, 1)->locale('id')->translatedFormat('F') }}</option>
                        @endforeach
                      </select>
                      @error('documentPeriodMonth') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                  @endif

                  @foreach($this->numericMonitoringItems as $jpItem)
                    <div>
                      <label class="mb-1 block text-xs font-semibold text-ink-700">Jumlah {{ $jpItem->unit_label ?: 'JP' }} ({{ $jpItem->name }}) *</label>
                      <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        max="1000"
                        wire:model="documentJpValues.{{ $jpItem->id }}"
                        placeholder="Contoh: 8"
                        class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                      />
                      @error('documentJpValues.'.$jpItem->id) <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                  @endforeach
                </div>
              </div>
            @endif

            <div>
              @if($editingDocumentId)
                <label class="mb-1 block text-xs font-semibold text-ink-700">Ganti Berkas Dokumen (PDF, Word, Excel, PPT, Gambar, ZIP — Maks. 25 MB)</label>
                <input
                  type="file"
                  wire:model="fileUpload"
                  class="w-full rounded-xl border border-border-300 bg-surface-100/50 px-3 py-2 text-sm text-ink-800 file:mr-3 file:rounded-lg file:border-0 file:bg-bps-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-bps-blue-700"
                />
                <div wire:loading wire:target="fileUpload" class="mt-1 text-xs font-medium text-bps-blue-600">Mengunggah berkas...</div>
                @error('fileUpload') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              @else
                <label class="mb-1 block text-xs font-semibold text-ink-700">Pilih Berkas Dokumen (bisa lebih dari satu; PDF, Word, Excel, PPT, Gambar, ZIP — Maks. 25 MB per berkas)</label>
                <input
                  type="file"
                  multiple
                  wire:model="fileUploads"
                  class="w-full rounded-xl border border-border-300 bg-surface-100/50 px-3 py-2 text-sm text-ink-800 file:mr-3 file:rounded-lg file:border-0 file:bg-bps-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-bps-blue-700"
                />
                <div wire:loading wire:target="fileUploads" class="mt-1 text-xs font-medium text-bps-blue-600">Mengunggah berkas...</div>
                <p class="mt-1 text-xs text-ink-500">Bisa pilih beberapa berkas sekaligus; judul tiap dokumen otomatis dari nama berkas.</p>
                @error('fileUploads') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                @error('fileUploads.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                @error('fileUpload') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              @endif
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Judul Dokumen <span class="font-normal text-ink-400">(otomatis dari nama berkas bila dikosongkan; diabaikan saat lebih dari satu berkas)</span></label>
              <input
                type="text"
                wire:model="documentTitle"
                placeholder="Contoh: Risalah Lelang Kendaraan Dinas 2026"
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
              />
              @error('documentTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Atau Tautan Eksternal (Google Drive / Aplikasi Pusat — Opsional)</label>
              <input
                type="url"
                wire:model="externalUrl"
                placeholder="https://drive.google.com/..."
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
              />
              @error('externalUrl') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Catatan / Deskripsi (Opsional)</label>
              <textarea
                wire:model="documentDescription"
                rows="2"
                placeholder="Keterangan tambahan dokumen..."
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
              ></textarea>
              @error('documentDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2.5 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeDocumentModal" class="rounded-xl border border-border-200 px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-surface-100">
                Batal
              </button>
              <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="fileUpload, fileUploads, saveDocument"
                class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-bps-blue-600 to-bps-green-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:from-bps-blue-700 hover:to-bps-green-700 disabled:opacity-50"
              >
                <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
                <span>Simpan Dokumen</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal Rename Dokumen (hanya judul) --}}
  @if($showRenameModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-xs" wire:click.self="closeRenameModal">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
          <h3 class="text-lg font-bold text-ink-900">Rename Dokumen</h3>
          <p class="mt-1 text-xs text-ink-500">Hanya judul tampilan yang berubah; nama berkas dan tautan tetap sama.</p>

          <form wire:submit="saveRename" class="mt-4 space-y-4">
            <div>
              <label for="rename-title" class="mb-1 block text-xs font-semibold text-ink-700">Judul Dokumen *</label>
              <input
                id="rename-title"
                type="text"
                wire:model="renameTitle"
                autofocus
                class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
              />
              @error('renameTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2.5 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeRenameModal" class="rounded-xl border border-border-200 px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-surface-100">
                Batal
              </button>
              <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="saveRename"
                class="inline-flex items-center gap-1.5 rounded-xl bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-bps-blue-700 disabled:opacity-50"
              >
                <x-heroicon-o-check class="h-4 w-4" />
                <span>Simpan Judul</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
