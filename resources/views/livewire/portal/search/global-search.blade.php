<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <div class="mb-6 flex gap-2">
      <input type="search" wire:model.live.debounce.300ms="query" wire:keydown.enter="search" placeholder="Ketik kata kunci pencarian..." class="flex-1 rounded-lg border border-border-200 bg-surface-100 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none" />
      <button type="button" wire:click="search" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">Cari</button>
    </div>

    @if(count($results) > 0)
      <div class="space-y-2">
        @foreach($results as $item)
          <div class="flex items-center justify-between rounded-xl border border-border-200 bg-app-bg p-3">
            <span class="text-sm font-medium text-ink-900">{{ $item['name'] }}</span>
            <span class="rounded-full bg-surface-100 px-2.5 py-0.5 text-xs font-medium text-ink-600">{{ $item['type'] }}</span>
          </div>
        @endforeach
      </div>
    @elseif(strlen($query) >= 2)
      <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">Tidak ada hasil ditemukan untuk "{{ $query }}".</div>
    @else
      <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">Ketik minimal 2 karakter untuk mencari data di portal.</div>
    @endif
  </div>
</div>
