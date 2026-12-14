<div class="space-y-5">
  {{-- Toolbar Atas: Breadcrumb, Pencarian, Tambah Folder & Tombol Upload --}}
  <div class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm">
    <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="min-w-0">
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
        <div class="relative w-full sm:w-64">
          <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
          <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari folder atau dokumen..."
            class="w-full rounded-xl border border-border-200 bg-surface-100/70 py-2 pl-9 pr-3 text-sm text-ink-800 placeholder:text-ink-400 focus:border-bps-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
          />
        </div>

        @if($this->canManage)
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
        @endif
      </div>
    </div>
  </div>

  {{-- Grid Folder / Subfolder --}}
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

          @if($this->canManage)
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
              </button>
              <button
                type="button"
                wire:click="deleteFolder({{ $folder->id }})"
                wire:confirm="Hapus folder '{{ $folder->name }}' beserta seluruh dokumen di dalamnya?"
                class="rounded-lg p-1 text-danger transition-colors hover:bg-red-50"
                title="Hapus folder"
              >
                <x-heroicon-o-trash class="h-4 w-4" />
              </button>
            </div>
          @endif
        </div>
      @endforeach
    </div>
  @elseif($currentFolderId === null)
    <div class="rounded-2xl border border-dashed border-border-300 bg-white p-8 text-center">
      <x-heroicon-o-folder-open class="mx-auto h-10 w-10 text-ink-400" />
      <p class="mt-2 text-sm font-semibold text-ink-700">Belum ada folder dokumen pada menu ini.</p>
      @if($this->canManage)
        <p class="mt-1 text-xs text-ink-500">Klik tombol <strong>Folder Baru</strong> untuk mulai mengelompokkan dokumen.</p>
      @endif
    </div>
  @endif

  {{-- Daftar Dokumen di Dalam Folder Aktif atau Hasil Pencarian --}}
  @if($currentFolderId !== null || $search !== '')
    <div class="relative overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-200 bg-surface-100/60 px-5 py-3.5">
        <div class="flex items-center gap-2">
          @if($currentFolderId !== null)
            <button
              type="button"
              wire:click="enterFolder({{ $this->currentFolder?->parent_id ?? 'null' }})"
              class="inline-flex items-center gap-1 rounded-lg border border-border-200 bg-white px-2.5 py-1 text-xs font-semibold text-ink-700 hover:bg-surface-100"
            >
              <x-heroicon-o-arrow-left class="h-3.5 w-3.5" />
              <span>Kembali</span>
            </button>
          @endif
          <h4 class="text-sm font-bold text-ink-900">
            {{ $this->currentFolder ? 'Isi Folder: '.$this->currentFolder->name : 'Hasil Pencarian Dokumen' }}
          </h4>
        </div>

        @if($this->canManage && $currentFolderId !== null)
          <button
            type="button"
            wire:click="openUploadDocument({{ $currentFolderId }})"
            class="inline-flex items-center gap-1.5 rounded-xl bg-bps-green-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-bps-green-700"
          >
            <x-heroicon-o-arrow-up-tray class="h-3.5 w-3.5" />
            <span>Tambah / Upload Dokumen ke Folder Ini</span>
          </button>
        @endif
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border-200 text-left text-sm">
          <thead class="bg-surface-100/50 text-xs font-semibold uppercase tracking-wider text-ink-500">
            <tr>
              <th class="px-5 py-3">Nama Dokumen</th>
              @if($currentFolderId === null)
                <th class="px-5 py-3">Folder</th>
              @endif
              <th class="px-5 py-3">Tipe / Ukuran</th>
              <th class="px-5 py-3">Diunggah</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-200 bg-white">
            @forelse($this->documents as $doc)
              <tr class="transition-colors hover:bg-bps-blue-50/30">
                <td class="px-5 py-3.5">
                  <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold uppercase text-white {{ $doc->file ? 'bg-bps-blue-600' : 'bg-bps-orange-500' }}">
                      {{ $doc->file?->extension ?: 'LINK' }}
                    </span>
                    <div>
                      <div class="font-semibold text-ink-900">{{ $doc->title }}</div>
                      @if($doc->description)
                        <div class="mt-0.5 text-xs text-ink-500">{{ $doc->description }}</div>
                      @endif
                      @if($doc->file)
                        <div class="mt-0.5 font-mono text-[11px] text-ink-400">{{ $doc->file->original_name }}</div>
                      @endif
                    </div>
                  </div>
                </td>
                @if($currentFolderId === null)
                  <td class="px-5 py-3.5">
                    <button
                      type="button"
                      wire:click="enterFolder({{ $doc->module_folder_id }})"
                      class="inline-flex items-center gap-1 rounded-full bg-bps-blue-50 px-2.5 py-0.5 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-100"
                    >
                      <x-heroicon-o-folder class="h-3.5 w-3.5" />
                      {{ $doc->folder?->name }}
                    </button>
                  </td>
                @endif
                <td class="px-5 py-3.5 text-xs text-ink-600">
                  @if($doc->file)
                    <span class="font-semibold uppercase">{{ $doc->file->extension }}</span>
                    <span class="text-ink-400">&middot; {{ number_format(max(1, $doc->file->size_bytes / 1024), 0, ',', '.') }} KB</span>
                  @else
                    <span class="rounded-full bg-bps-orange-50 px-2.5 py-0.5 font-semibold text-bps-orange-700">Tautan Eksternal</span>
                  @endif
                </td>
                <td class="px-5 py-3.5 text-xs text-ink-500">
                  <div>{{ $doc->created_at?->format('d/m/Y H:i') }}</div>
                  <div class="text-ink-400">{{ $doc->creator?->name ?? $doc->creator?->username ?? '-' }}</div>
                </td>
                <td class="px-5 py-3.5 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    @if($doc->file_id)
                      <x-portal.file-actions :file="$doc->file" :download-url="route('module-documents.download', $doc)" ukuran="xs" />
                    @endif

                    @if($doc->external_url)
                      <a
                        href="{{ route('module-documents.download', $doc) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded-lg bg-bps-orange-50 px-2.5 py-1.5 text-xs font-semibold text-bps-orange-700 transition-colors hover:bg-bps-orange-100"
                      >
                        <x-heroicon-o-arrow-top-right-on-square class="h-3.5 w-3.5" />
                        <span>Buka Tautan</span>
                      </a>
                    @endif

                    @if($this->canManage)
                      <button
                        type="button"
                        wire:click="openEditDocument({{ $doc->id }})"
                        class="rounded-lg border border-border-200 p-1.5 text-ink-600 transition-colors hover:bg-surface-100 hover:text-ink-900"
                        title="Edit dokumen"
                      >
                        <x-heroicon-o-pencil-square class="h-3.5 w-3.5" />
                      </button>
                      <button
                        type="button"
                        wire:click="deleteDocument({{ $doc->id }})"
                        wire:confirm="Hapus dokumen '{{ $doc->title }}'?"
                        class="rounded-lg border border-red-200 p-1.5 text-danger transition-colors hover:bg-red-50"
                        title="Hapus dokumen"
                      >
                        <x-heroicon-o-trash class="h-3.5 w-3.5" />
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ $currentFolderId === null ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-ink-400">
                  Belum ada dokumen di folder ini.
                  @if($this->canManage)
                    Klik tombol <strong>Upload Dokumen</strong> untuk menambahkan berkas atau tautan.
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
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
                </div>
              </div>
            @endif

            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Pilih Berkas Dokumen (PDF, Word, Excel, PPT, Gambar, ZIP — Maks. 25 MB)</label>
              <input
                type="file"
                wire:model="fileUpload"
                class="w-full rounded-xl border border-border-300 bg-surface-100/50 px-3 py-2 text-sm text-ink-800 file:mr-3 file:rounded-lg file:border-0 file:bg-bps-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-bps-blue-700"
              />
              <div wire:loading wire:target="fileUpload" class="mt-1 text-xs font-medium text-bps-blue-600">Mengunggah berkas...</div>
              @error('fileUpload') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-ink-700">Judul Dokumen <span class="font-normal text-ink-400">(otomatis dari nama berkas bila dikosongkan)</span></label>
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
                wire:target="fileUpload, saveDocument"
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
</div>
