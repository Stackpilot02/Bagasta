<x-portal.module-tabs module-key="perencanaan_hukum" main-label="Dokumen Hukum & Perencanaan">
  <div class="relative mb-6 overflow-hidden rounded-2xl border border-bps-green-500/20 bg-white p-5 shadow-sm">
    <div class="absolute inset-x-0 top-0 h-1 bg-bps-green-600"></div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-1 flex-col gap-3 sm:flex-row">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari judul atau nomor dokumen..." class="w-full max-w-sm rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-900 placeholder:text-ink-400 focus:border-bps-green-500 focus:outline-none focus:ring-2 focus:ring-bps-green-500/20" />
        <select wire:model.live="categoryFilter" class="rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-700 focus:border-bps-green-500 focus:outline-none">
          <option value="">Semua Kategori</option>
          <option value="SOP">SOP</option>
          <option value="SK">SK</option>
          <option value="Surat Edaran">Surat Edaran</option>
          <option value="Perjanjian">Perjanjian</option>
          <option value="MoU">MoU</option>
          <option value="Rencana Kerja">Rencana Kerja</option>
          <option value="Lainnya">Lainnya</option>
        </select>
      </div>
      @can('perencanaan_hukum.manage')
        <button type="button" wire:click="openCreate" class="inline-flex items-center justify-center gap-2 rounded-xl bg-bps-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-bps-green-700 focus:outline-none focus:ring-2 focus:ring-bps-green-500 focus:ring-offset-2">
          <x-heroicon-o-plus class="h-4 w-4" /> Tambah Dokumen
        </button>
      @endcan
    </div>
  </div>

  <div class="relative overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
    <div class="bps-tricolor-bar h-1 w-full"></div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-ink-700">
        <thead class="border-b border-border-200 bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
          <tr>
            <th class="px-6 py-3.5">Dokumen</th>
            <th class="px-6 py-3.5">Nomor</th>
            <th class="px-6 py-3.5">Kategori</th>
            <th class="px-6 py-3.5">Status</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200">
          @forelse($documents as $doc)
            <tr class="hover:bg-surface-100/50">
              <td class="px-6 py-4">
                <div class="font-semibold text-ink-900">{{ $doc->title }}</div>
                <div class="mt-0.5 text-xs text-ink-400">
                  {{ $doc->issued_date?->format('d/m/Y') ?? 'Tanpa tanggal' }}
                  @if($doc->version) &middot; Versi {{ $doc->version }} @endif
                </div>
              </td>
              <td class="px-6 py-4 text-ink-600">{{ $doc->number ?? '-' }}</td>
              <td class="px-6 py-4">
                @php
                  $catBadge = match($doc->category) {
                    'SOP', 'Rencana Kerja' => 'bg-bps-blue-50 text-bps-blue-700',
                    'SK', 'Perjanjian', 'MoU' => 'bg-bps-green-50 text-bps-green-700',
                    default => 'bg-bps-orange-50 text-bps-orange-700',
                  };
                @endphp
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $catBadge }}">{{ $doc->category }}</span>
              </td>
              <td class="px-6 py-4">
                @if($doc->is_active)
                  <span class="inline-flex items-center rounded-full bg-success/10 px-2 py-0.5 text-xs font-medium text-success">Aktif</span>
                @else
                  <span class="inline-flex items-center rounded-full bg-ink-100 px-2 py-0.5 text-xs font-medium text-ink-600">Arsip</span>
                @endif
              </td>
              <td class="px-6 py-4 text-right text-xs font-semibold text-primary-600">
                <div class="flex flex-wrap items-center justify-end gap-2">
                  @if($doc->file_id)
                    <x-portal.file-actions :file="$doc->file" ukuran="xs" />
                  @endif
                  @can('perencanaan_hukum.manage')
                    <button type="button" wire:click="toggleActive({{ $doc->id }})" class="font-medium text-ink-600 hover:text-ink-900">
                      {{ $doc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                    <button type="button" wire:click="openEdit({{ $doc->id }})" class="font-medium text-primary-600 hover:text-primary-800">Edit</button>
                    <button type="button" wire:click="delete({{ $doc->id }})" wire:confirm="Hapus dokumen ini?" class="font-medium text-red-600 hover:text-red-800">Hapus</button>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-6 py-8 text-center text-sm text-ink-500">Belum ada dokumen perencanaan dan hukum.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($documents->hasPages())
      <div class="border-t border-border-200 px-6 py-4">
        {{ $documents->links() }}
      </div>
    @endif
  </div>

  @if($showForm)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="flex items-start justify-between gap-4">
            <div>
              <h2 class="text-lg font-semibold text-ink-900">{{ $editingId ? 'Ubah Dokumen' : 'Tambah Dokumen' }}</h2>
              <p class="mt-1 text-sm text-ink-500">SOP, SK, surat edaran, perjanjian, dan dokumen perencanaan lainnya.</p>
            </div>
            <button type="button" wire:click="closeForm" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-700">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="save" class="mt-5 space-y-4">
            <div class="grid gap-3 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Kategori *</label>
                <select wire:model="category" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="">Pilih Kategori</option>
                  @foreach(\App\Livewire\Portal\PlanningLegal\PlanningLegalIndex::CATEGORIES as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                  @endforeach
                </select>
                @error('category') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Nomor Dokumen</label>
                <input type="text" wire:model="number" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Judul *</label>
              <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
              @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Ditetapkan</label>
                <input type="date" wire:model="issuedDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('issuedDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Berlaku</label>
                <input type="date" wire:model="effectiveDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('effectiveDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Versi</label>
                <input type="text" wire:model="version" placeholder="1.0" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('version') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Catatan</label>
              <textarea wire:model="notes" rows="2" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
              @error('notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Tautan Dokumen (opsional)</label>
              <input type="url" wire:model="externalUrl" placeholder="https://..." class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
              @error('externalUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Berkas {{ $editingId ? '(kosongkan bila tidak diganti)' : '*' }}</label>
              <input type="file" wire:model="documentFile" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
              <div wire:loading wire:target="documentFile" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
              @error('documentFile') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-ink-700">
              <input type="checkbox" wire:model="isActive" class="rounded border-border-200 text-primary-700 focus:ring-primary-500" />
              Dokumen aktif
            </label>

            <div class="flex items-center justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeForm" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
              <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</x-portal.module-tabs>
