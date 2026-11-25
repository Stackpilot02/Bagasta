<x-portal.module-tabs module-key="bmn" main-label="Inventaris Aset">
<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="grid w-full grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-medium text-ink-500">Cari Aset (Kode, NUP, Nama, Merk)</label>
          <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Ketik kata kunci..." />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Kondisi</label>
          <select wire:model.live="condition" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua Kondisi</option>
            <option value="Baik">Baik</option>
            <option value="Rusak Ringan">Rusak Ringan</option>
            <option value="Rusak Berat">Rusak Berat</option>
          </select>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Ruangan</label>
          <select wire:model.live="roomId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua Ruangan</option>
            @foreach($this->rooms as $room)
              <option value="{{ $room->id }}">{{ $room->name }}</option>
            @endforeach
          </select>
        </div>
      </div>

      @can('bmn.manage')
      <div>
        <button type="button" wire:click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
          Tambah Aset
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
            <th class="px-6 py-3.5">Kode / NUP</th>
            <th class="px-6 py-3.5">Nama Aset</th>
            <th class="px-6 py-3.5">Merk / Tipe</th>
            <th class="px-6 py-3.5">Ruangan</th>
            <th class="px-6 py-3.5">Penanggung Jawab</th>
            <th class="px-6 py-3.5">Kondisi</th>
            @can('bmn.manage')
            <th class="px-6 py-3.5 text-right">Aksi</th>
            @endcan
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @forelse($this->assets as $asset)
            <tr class="hover:bg-surface-100 transition-colors">
              <td class="px-6 py-4 font-mono text-xs text-ink-600">
                <div class="font-semibold text-ink-900">{{ $asset->asset_code }}</div>
                <div class="text-ink-400">NUP: {{ $asset->nup }}</div>
              </td>
              <td class="px-6 py-4 font-medium text-ink-900">{{ $asset->name }}</td>
              <td class="px-6 py-4 text-ink-700">
                {{ $asset->brand ?? '-' }} {{ $asset->type_model ? '(' . $asset->type_model . ')' : '' }}
              </td>
              <td class="px-6 py-4 text-ink-700">{{ $asset->room?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $asset->responsibleEmployee?->name ?? '-' }}</td>
              <td class="px-6 py-4">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                  @if($asset->condition === 'Baik') bg-emerald-50 text-emerald-700
                  @elseif($asset->condition === 'Rusak Ringan') bg-amber-50 text-amber-700
                  @else bg-rose-50 text-rose-700 @endif">
                  {{ $asset->condition }}
                </span>
              </td>
              @can('bmn.manage')
              <td class="px-6 py-4 text-right">
                <div class="flex justify-end gap-1">
                  <button type="button" wire:click="openEdit({{ $asset->id }})" class="p-1 text-ink-500 hover:text-ink-800">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                  </button>
                  <button type="button" wire:click="delete({{ $asset->id }})" onclick="return confirm('Hapus aset ini?')" class="p-1 text-red-500 hover:text-red-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                  </button>
                </div>
              </td>
              @endcan
            </tr>
          @empty
            <tr>
              <td colspan="7" class="px-6 py-12 text-center text-sm text-ink-400">
                Tidak ada data aset BMN.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="border-t border-border-200 px-6 py-3">
      {{ $this->assets->links() }}
    </div>
  </div>

  @if($showForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="relative w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
        <h2 class="mb-4 text-lg font-semibold text-ink-900">{{ $editingId ? 'Edit Aset' : 'Tambah Aset BMN' }}</h2>
        <form wire:submit="save" class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Kode Barang *</label>
              <input type="text" wire:model="assetCode" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">NUP *</label>
              <input type="text" wire:model="nup" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Nama Barang *</label>
            <input type="text" wire:model="name" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Merk</label>
              <input type="text" wire:model="brand" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">Tipe / Model</label>
              <input type="text" wire:model="typeModel" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Ruangan</label>
              <select wire:model="formRoomId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="">Pilih Ruangan</option>
                @foreach($this->rooms as $room)
                  <option value="{{ $room->id }}">{{ $room->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">Penanggung Jawab</label>
              <select wire:model="responsibleEmployeeId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="">Pilih Pegawai</option>
                @foreach($this->employees as $emp)
                  <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Kondisi *</label>
              <select wire:model="formCondition" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required>
                <option value="Baik">Baik</option>
                <option value="Rusak Ringan">Rusak Ringan</option>
                <option value="Rusak Berat">Rusak Berat</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">Tahun Perolehan</label>
              <input type="number" wire:model="acquisitionYear" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
            </div>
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
</x-portal.module-tabs>
