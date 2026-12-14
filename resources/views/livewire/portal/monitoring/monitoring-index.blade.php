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
    </div>

    <div class="mt-5 flex flex-wrap items-end gap-3">
      <label class="flex flex-col gap-1 text-xs font-medium text-ink-600">
        Tahun
        <input type="number" min="2000" max="2100" wire:model.live="year"
               class="w-24 rounded-xl border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30" />
      </label>
      <label class="flex flex-col gap-1 text-xs font-medium text-ink-600">
        Bulan
        <select wire:model.live="month"
                class="w-36 rounded-xl border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/30">
          @foreach(range(1, 12) as $bulan)
            <option value="{{ $bulan }}">{{ \Carbon\Carbon::create(2026, $bulan, 1)->locale('id')->translatedFormat('F') }}</option>
          @endforeach
        </select>
      </label>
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

  @if($items->isEmpty())
    <section class="rounded-2xl border border-dashed border-border-200 bg-white p-10 text-center shadow-sm">
      <x-heroicon-o-clipboard-document-list class="mx-auto h-10 w-10 text-ink-300" />
      <p class="mt-3 text-sm font-medium text-ink-600">Belum ada item monitoring.</p>
      <p class="mt-1 text-xs text-ink-500">Item dapat ditambahkan pengelola melalui tombol Kelola Item.</p>
    </section>
  @else
    <section class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
      <p class="text-sm text-ink-500">Daftar status pegawai akan tampil di sini.</p>
    </section>
  @endif
</div>
