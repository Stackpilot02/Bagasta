<div class="space-y-6">
  <div class="relative overflow-hidden rounded-2xl border border-bps-orange-500/20 bg-white p-5 shadow-sm lg:p-6">
    <div class="absolute inset-x-0 top-0 h-1 bg-bps-orange-500"></div>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="w-full sm:max-w-md">
        <label class="mb-1 block text-xs font-semibold text-ink-600">Cari Dokumen / Template</label>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, kode, atau tipe dokumen..." class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-orange-500 focus:ring-2 focus:ring-bps-orange-500/20" />
      </div>

      @if($canManage)
        <button type="button" wire:click="openUploadModal" class="inline-flex items-center gap-2 rounded-xl bg-bps-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-bps-orange-700 transition-colors focus:outline-none focus:ring-2 focus:ring-bps-orange-500 focus:ring-offset-2">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16v-6m0 0l-3 3m3-3l3 3m-2 9H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
          Upload Dokumen
        </button>
      @endif
    </div>
  </div>

  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($templates as $tpl)
      @php
        $ext = $tpl->templateFile?->extension;
        $topBarClass = match($ext) {
          'docx', 'doc' => 'bg-bps-blue-600',
          'xlsx', 'xls' => 'bg-bps-green-600',
          'pptx', 'ppt', 'pdf' => 'bg-bps-orange-500',
          default => 'bps-tricolor-bar',
        };
      @endphp
      <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-border-200 bg-white p-5 shadow-sm transition-all hover:-translate-y-0.5 hover:border-bps-blue-300 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 {{ $topBarClass }}"></div>
        <div class="flex items-start justify-between gap-3 pt-1">
          <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-white shadow-sm
            {{ $tpl->templateFile ? match($tpl->templateFile->extension) { 'docx', 'doc' => 'bg-bps-blue-600', 'xlsx', 'xls' => 'bg-bps-green-600', 'pptx', 'ppt' => 'bg-bps-orange-500', 'pdf' => 'bg-bps-orange-600', 'zip' => 'bg-ink-500', default => 'bg-bps-blue-600' } : 'bg-bps-blue-600' }}">
            <span class="text-[10px] font-bold uppercase">{{ $tpl->templateFile?->extension ?? 'Link' }}</span>
          </span>
          <div class="flex flex-col items-end gap-1">
            <span class="rounded-full bg-bps-blue-50 px-2.5 py-0.5 text-xs font-semibold text-bps-blue-700">{{ $tpl->document_type }}</span>
            @if(! $tpl->is_active)
              <span class="rounded-md bg-ink-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-ink-500">Nonaktif</span>
            @endif
          </div>
        </div>

        <p class="mt-4 font-mono text-[11px] font-semibold text-primary-600">{{ $tpl->code }}</p>
        <h3 class="mt-1 text-sm font-semibold leading-snug text-ink-900">{{ $tpl->name }}</h3>

        @if($tpl->templateFile)
          <p class="mt-2 text-xs text-ink-500">{{ $tpl->templateFile->original_name }}</p>
        @elseif($tpl->external_url)
          <p class="mt-2 truncate text-xs text-ink-500">{{ $tpl->external_url }}</p>
        @endif

        <div class="mt-3 flex items-center gap-2 text-xs text-ink-500">
          <span class="inline-flex items-center gap-1">
            <x-heroicon-o-user class="h-3.5 w-3.5" />
            {{ $tpl->templateFile?->uploader?->username ?? '-' }}
          </span>
          <span aria-hidden="true">&middot;</span>
          <span>v{{ $tpl->version }}</span>
        </div>

        <div class="mt-auto pt-4">
          <div class="flex items-center gap-2 border-t border-border-200 pt-4">
            @if($tpl->template_file_id)
              <a href="{{ route('document-center.download', $tpl) }}" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary-700 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500">
                <x-heroicon-o-arrow-down-tray class="h-4 w-4" /> Download
              </a>
            @elseif($tpl->external_url)
              <a href="{{ $tpl->external_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary-700 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500">
                <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" /> Buka Tautan
              </a>
            @endif
            <a href="{{ route('generator.overtime') }}" class="inline-flex items-center justify-center gap-1 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100">
              Gunakan
            </a>
          </div>

          @if($canManage)
            <div class="mt-2 flex items-center justify-end gap-3 text-xs font-medium">
              <button type="button" wire:click="toggleActive({{ $tpl->id }})" class="text-ink-500 hover:text-ink-800">{{ $tpl->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
              <button type="button" wire:click="openEdit({{ $tpl->id }})" class="text-primary-600 hover:text-primary-800">Edit</button>
              <button type="button" wire:click="deleteTemplate({{ $tpl->id }})" wire:confirm="Hapus dokumen ini?" class="text-red-600 hover:text-red-800">Hapus</button>
            </div>
          @endif
        </div>
      </article>
    @empty
      <div class="col-span-full rounded-2xl border border-dashed border-border-200 bg-surface-100/50 p-10 text-center">
        <x-heroicon-o-folder class="mx-auto h-10 w-10 text-ink-300" />
        <p class="mt-3 text-sm font-medium text-ink-700">Belum ada dokumen tersedia</p>
        <p class="mt-1 text-xs text-ink-500">Unggah dokumen pertama untuk berbagi template dengan rekan kerja.</p>
      </div>
    @endforelse
  </div>

  @if($showUploadModal)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeUploadModal">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="relative w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
          <h2 class="text-lg font-semibold text-ink-900">{{ $editingId ? 'Ubah Dokumen / Template' : 'Upload Dokumen / Template' }}</h2>
          <button type="button" wire:click="closeUploadModal" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
            <x-heroicon-o-x-mark class="h-5 w-5" />
          </button>
        </div>

        <form wire:submit="saveDocument" class="space-y-4">
          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">Nama Dokumen / Template *</label>
            <input type="text" wire:model="name" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Jenis Dokumen *</label>
              <select wire:model="documentType" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required>
                <option value="Word">Word (.docx)</option>
                <option value="Excel">Excel (.xlsx)</option>
                <option value="PowerPoint">PowerPoint (.pptx)</option>
                <option value="PDF">PDF</option>
                <option value="Formulir">Formulir</option>
                <option value="SOP">SOP</option>
                <option value="Panduan">Panduan</option>
                <option value="Tautan">Tautan</option>
                <option value="Lainnya">Lainnya</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Versi</label>
              <input type="text" wire:model="version" placeholder="1.0" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">Tautan Dokumen (opsional)</label>
            <input type="url" wire:model="externalUrl" placeholder="https://..." class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            @error('externalUrl') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            <p class="mt-1 text-[11px] text-ink-400">Isi tautan bila dokumen disimpan di luar BAGASTA.</p>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">File Dokumen {{ $editingId ? '(kosongkan bila tidak diganti)' : '*' }}</label>
            <input type="file" wire:model="fileUpload" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            @error('fileUpload') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            <p class="mt-1 text-[11px] text-ink-400">Format: .doc, .docx, .xls, .xlsx, .ppt, .pptx, .pdf, .zip &mdash; maks. 20 MB</p>
          </div>

          <div class="flex justify-end gap-3 border-t border-border-200 pt-4">
            <button type="button" wire:click="closeUploadModal" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800 disabled:opacity-50">
              <span wire:loading.remove wire:target="saveDocument">{{ $editingId ? 'Simpan Perubahan' : 'Unggah Dokumen' }}</span>
              <span wire:loading wire:target="saveDocument">Menyimpan...</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
</div>