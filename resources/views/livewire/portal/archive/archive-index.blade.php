<x-portal.module-tabs module-key="arsip" main-label="Arsip Dokumen" :extra-label="'Semua Berkas'" :hide-main="true" :hide-folders="true">
<div class="space-y-6">
  <div class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm lg:p-6">
    <div class="absolute inset-x-0 top-0 h-1 bg-bps-blue-600"></div>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="grid w-full grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-semibold text-ink-600">Cari Arsip (Judul / Nomor / Deskripsi)</label>
          <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20" placeholder="Ketik kata kunci..." />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold text-ink-600">Kategori Arsip</label>
          <select wire:model.live="categoryId" class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20">
            <option value="">Semua Kategori</option>
            @foreach($this->categories as $cat)
              <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
          </select>
        </div>
      </div>

      @canany(['arsip.upload', 'arsip.manage'])
      <div>
        <button type="button" wire:click="openCreate" class="inline-flex items-center gap-2 rounded-xl bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-bps-blue-700">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
          Upload Arsip
        </button>
      </div>
      @endcanany
    </div>
  </div>

  <div class="relative overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
    <div class="bps-tricolor-bar h-1 w-full"></div>
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-border-200 text-sm text-left">
        <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
          <tr>
            <th class="px-6 py-3.5">Judul Arsip</th>
            <th class="px-6 py-3.5">Kategori</th>
            <th class="px-6 py-3.5">Nomor / Tanggal</th>
            <th class="px-6 py-3.5">Pengunggah</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @forelse($this->archives as $arc)
            <tr class="hover:bg-bps-blue-50/40 transition-colors">
              <td class="px-6 py-4">
                <div class="font-semibold text-ink-900">{{ $arc->title }}</div>
                @if($arc->description)
                  <div class="text-xs text-ink-500 line-clamp-1 mt-0.5">{{ $arc->description }}</div>
                @endif
              </td>
              <td class="px-6 py-4 text-ink-700">
                <span class="inline-flex rounded-full bg-bps-blue-50 px-2.5 py-0.5 text-xs font-semibold text-bps-blue-700">
                  {{ $arc->category?->name ?? '-' }}
                </span>
              </td>
              <td class="px-6 py-4 text-xs text-ink-600 font-mono">
                <div>{{ $arc->document_number ?? '-' }}</div>
                <div class="text-ink-400">{{ $arc->document_date ? $arc->document_date->format('d/m/Y') : '' }}</div>
              </td>
              <td class="px-6 py-4 text-xs text-ink-600">{{ $arc->creator?->username ?? '-' }}</td>
              <td class="px-6 py-4 text-right">
                <div class="flex justify-end gap-2">
                  @if($arc->file)
                    <x-portal.file-actions :file="$arc->file" />
                  @endif
                  @can('arsip.manage')
                    <button type="button" wire:click="openEdit({{ $arc->id }})" class="inline-flex items-center gap-1 rounded border border-border-200 px-2.5 py-1 text-xs font-medium text-ink-700 hover:bg-surface-100">
                      Edit
                    </button>
                  @endcan
                  @canany(['arsip.delete', 'arsip.manage'])
                    <button type="button" wire:click="delete({{ $arc->id }})" onclick="return confirm('Hapus arsip ini?')" class="p-1 text-red-500 hover:text-red-700">
                      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                    </button>
                  @endcanany
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-6 py-12 text-center text-sm text-ink-400">
                Tidak ada data arsip.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="border-t border-border-200 px-6 py-3">
      {{ $this->archives->links() }}
    </div>
  </div>

  @if($showForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="relative w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
        <h2 class="mb-4 text-lg font-semibold text-ink-900">{{ $editingId ? 'Ubah Arsip' : 'Upload Arsip Baru' }}</h2>
        <form wire:submit="save" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-ink-500">Kategori *</label>
            <select wire:model="formCategoryId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required>
              <option value="">Pilih Kategori</option>
              @foreach($this->categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Judul Arsip *</label>
            <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Nomor Dokumen</label>
              <input type="text" wire:model="documentNumber" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">Tanggal Dokumen</label>
              <input type="date" wire:model="documentDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Deskripsi</label>
            <textarea wire:model="description" rows="2" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Tautan Dokumen (opsional)</label>
            <input type="url" wire:model="externalUrl" placeholder="https://..." class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            @error('externalUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">File Dokumen {{ $editingId ? '(kosongkan bila tidak diganti)' : '*' }}</label>
            <input type="file" wire:model="fileUpload" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            <div wire:loading wire:target="fileUpload" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
            @error('fileUpload') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>
          <div class="flex justify-end gap-3 pt-4 border-t border-border-200">
            <button type="button" wire:click="closeForm" class="rounded-lg border px-4 py-2 text-sm text-ink-700">Batal</button>
            <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
</div>

<x-slot:extra>
  <livewire:portal.archive.file-library />
</x-slot:extra>
</x-portal.module-tabs>
