<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="w-full sm:max-w-md">
        <label class="mb-1 block text-xs font-medium text-ink-500">Cari Dokumen / Template</label>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, kode, atau tipe dokumen..." class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
      </div>

      <button type="button" wire:click="openUploadModal" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800 transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16v-6m0 0l-3 3m3-3l3 3m-2 9H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
        Upload Dokumen
      </button>
    </div>
  </div>

  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($templates as $tpl)
      <article class="group flex flex-col rounded-2xl border border-border-200 bg-white p-5 shadow-sm transition-all hover:border-primary-300 hover:shadow-md">
        <div class="flex items-start justify-between gap-3">
          <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-white shadow-sm
            {{ match($tpl->templateFile?->extension) { 'docx', 'doc' => 'bg-blue-500', 'xlsx', 'xls' => 'bg-emerald-600', 'pptx', 'ppt' => 'bg-orange-500', 'pdf' => 'bg-red-500', 'zip' => 'bg-ink-400', default => 'bg-primary-600' } }}">
            <span class="text-[10px] font-bold uppercase">{{ $tpl->templateFile?->extension ?? $tpl->document_type }}</span>
          </span>
          <span class="rounded-md bg-surface-100 px-2 py-0.5 text-xs font-semibold text-ink-500">{{ $tpl->document_type }}</span>
        </div>

        <p class="mt-4 font-mono text-[11px] font-semibold text-primary-600">{{ $tpl->code }}</p>
        <h3 class="mt-1 text-sm font-semibold leading-snug text-ink-900">{{ $tpl->name }}</h3>

        @if($tpl->templateFile)
          <p class="mt-2 text-xs text-ink-500">{{ $tpl->templateFile->original_name }}</p>
        @endif

        <div class="mt-3 flex items-center gap-2 text-xs text-ink-500">
          <span class="inline-flex items-center gap-1">
            <x-heroicon-o-user class="h-3.5 w-3.5" />
            {{ $tpl->templateFile?->uploader?->username ?? '-' }}
          </span>
          <span aria-hidden="true">&middot;</span>
          <span>v{{ $tpl->version }}</span>
        </div>

        <div class="mt-4 flex items-center gap-2 border-t border-border-200 pt-4">
          @if($tpl->templateFile)
            <a href="{{ route('files.download', $tpl->templateFile->id) }}" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary-700 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500">
              <x-heroicon-o-arrow-down-tray class="h-4 w-4" /> Download
            </a>
          @endif
          <a href="{{ route('generator.overtime') }}" class="inline-flex items-center justify-center gap-1 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100">
            Gunakan
          </a>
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
          <h2 class="text-lg font-semibold text-ink-900">Upload Dokumen / Template</h2>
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
                <option value="Lainnya">Lainnya</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Versi</label>
              <input type="text" wire:model="version" placeholder="1.0" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">File Dokumen *</label>
            <input type="file" wire:model="fileUpload" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            @error('fileUpload') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            <p class="mt-1 text-[11px] text-ink-400">Format: .doc, .docx, .xls, .xlsx, .ppt, .pptx, .pdf, .zip &mdash; maks. 20 MB</p>
          </div>

          <div class="flex justify-end gap-3 border-t border-border-200 pt-4">
            <button type="button" wire:click="closeUploadModal" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800 disabled:opacity-50">
              <span wire:loading.remove wire:target="saveDocument">Unggah Dokumen</span>
              <span wire:loading wire:target="saveDocument">Mengunggah...</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
</div>