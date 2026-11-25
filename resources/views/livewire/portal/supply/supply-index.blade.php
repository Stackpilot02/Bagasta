<x-portal.module-tabs module-key="perlengkapan" main-label="Persediaan Barang">
<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="w-full sm:w-72">
        <label class="mb-1 block text-xs font-medium text-ink-500">Cari Barang (Nama / Kode)</label>
        <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Ketik kata kunci..." />
      </div>
      @can('perlengkapan.manage')
      <button type="button" wire:click="openForm" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
        Catat Pergerakan Stok
      </button>
      @endcan
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-border-200 text-sm text-left">
        <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
          <tr>
            <th class="px-6 py-3.5">Kode</th>
            <th class="px-6 py-3.5">Nama Barang</th>
            <th class="px-6 py-3.5">Satuan</th>
            <th class="px-6 py-3.5 text-right">Stok</th>
            <th class="px-6 py-3.5 text-right">Stok Minimum</th>
            <th class="px-6 py-3.5">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @forelse($this->items as $item)
            <tr class="hover:bg-surface-100 transition-colors">
              <td class="px-6 py-4 font-mono text-xs text-ink-600">{{ $item->code }}</td>
              <td class="px-6 py-4 font-medium text-ink-900">{{ $item->name }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $item->unit }}</td>
              <td class="px-6 py-4 text-right font-semibold text-ink-900">{{ number_format($item->stock, 2) }}</td>
              <td class="px-6 py-4 text-right text-ink-600">{{ number_format($item->minimum_stock, 2) }}</td>
              <td class="px-6 py-4">
                @if($item->stock <= $item->minimum_stock)
                  <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700">Perlu Pengadaan</span>
                @else
                  <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Tersedia</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-400">
                Tidak ada data barang perlengkapan.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($showForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="relative w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
        <h2 class="mb-4 text-lg font-semibold text-ink-900">Catat Pergerakan Stok</h2>
        <form wire:submit="saveMovement" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-ink-500">Barang *</label>
            <select wire:model="itemId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required>
              <option value="">Pilih Barang</option>
              @foreach($this->items as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Jenis Pergerakan *</label>
              <select wire:model="movementType" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="IN">Masuk (IN)</option>
                <option value="OUT">Keluar (OUT)</option>
                <option value="ADJUSTMENT">Penyesuaian (ADJUSTMENT)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">Jumlah *</label>
              <input type="number" step="0.01" min="0.01" wire:model="quantity" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Tanggal *</label>
              <input type="date" wire:model="movementDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            </div>
            <div>
              <label class="block text-xs font-medium text-ink-500">Pegawai</label>
              <select wire:model="employeeId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="">Pilih (Opsional)</option>
                @foreach($this->employees as $emp)
                  <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Referensi</label>
            <input type="text" wire:model="reference" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Catatan</label>
            <textarea wire:model="notes" rows="2" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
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
