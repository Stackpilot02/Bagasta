<div>
@if($cards->isNotEmpty())
  <section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-sm font-bold text-ink-900">Monitoring Kepatuhan</h2>
        <p class="text-xs text-ink-500">{{ $canViewAll ? 'Rekap pegawai yang belum mengumpulkan dokumen wajib dan JP.' : 'Status pengumpulan dokumen dan JP Anda pada periode berjalan.' }}</p>
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      @foreach($cards as $card)
        @php($item = $card['item'])
        <article class="relative overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
          <div class="absolute inset-x-0 top-0 h-1 {{ $item->accent === 'bps-green' ? 'bg-bps-green-600' : ($item->accent === 'bps-orange' ? 'bg-bps-orange-500' : 'bg-bps-blue-600') }}"></div>
          <div class="flex h-full flex-col p-5 pt-4">
            <div class="flex items-start justify-between gap-3">
              <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $item->accent === 'bps-green' ? 'bg-bps-green-50 text-bps-green-700' : ($item->accent === 'bps-orange' ? 'bg-bps-orange-50 text-bps-orange-700' : 'bg-bps-blue-50 text-bps-blue-700') }}">
                <x-dynamic-component :component="'heroicon-'.$item->safeIcon()" class="h-5 w-5" />
              </span>
              <span class="rounded-full bg-surface-100 px-2.5 py-0.5 text-[11px] font-semibold text-ink-600">{{ $item->periodLabel($card['year'], $card['month']) }}</span>
            </div>

            <h3 class="mt-3 text-sm font-semibold text-ink-900">{{ $item->name }}</h3>

            @if($canViewAll)
              <div class="mt-2 flex items-baseline gap-2">
                <p class="text-2xl font-bold text-ink-900">{{ $card['summary']['done'] }}/{{ $card['summary']['total'] }}</p>
                <span class="text-xs font-semibold text-ink-500">{{ $card['summary']['percentage'] }}%</span>
              </div>
              <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-surface-100 ring-1 ring-border-200">
                <div class="h-full rounded-full bg-bps-green-600" style="width: {{ $card['summary']['percentage'] }}%"></div>
              </div>

              <div class="mt-3 text-xs text-ink-600">
                @if($card['remaining'] > 0)
                  <p class="font-medium text-ink-700">Belum ({{ $card['remaining'] }}):</p>
                  <p class="mt-0.5">
                    {{ implode(', ', $card['names']) }}@if($card['remaining'] > count($card['names']))
                      <span class="text-ink-500"> +{{ $card['remaining'] - count($card['names']) }} lainnya</span>
                    @endif
                  </p>
                @else
                  <p class="font-medium text-bps-green-700">Semua pegawai sudah mengumpulkan.</p>
                @endif
              </div>

              <div class="mt-auto pt-4">
                <a href="{{ route('monitoring.index', ['item' => $item->slug]) }}"
                   class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-bps-blue-500/30 bg-bps-blue-50 px-3 py-2 text-sm font-semibold text-bps-blue-700 transition-colors hover:bg-bps-blue-100">
                  Lihat semua
                  <x-heroicon-o-arrow-right class="h-4 w-4" />
                </a>
              </div>
            @else
              @php($status = $card['status'])
              <div class="mt-2">
                @if($item->isNumeric())
                  <p class="text-2xl font-bold text-ink-900">{{ (float) $status['value'] }}/{{ (float) $item->target_value }} <span class="text-sm font-semibold text-ink-500">{{ $item->unit_label }}</span></p>
                  <span class="mt-1 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $status['done'] ? 'bg-bps-green-50 text-bps-green-700' : 'bg-bps-orange-50 text-bps-orange-700' }}">
                    {{ $status['done'] ? 'Terpenuhi' : 'Belum terpenuhi' }}
                  </span>
                  @if($status['pending_value'] > 0)
                    <p class="mt-1 text-[11px] text-bps-orange-700">{{ (float) $status['pending_value'] }} {{ $item->unit_label }} menunggu verifikasi</p>
                  @endif
                  @if($canSubmitJp)
                    <button type="button" wire:click="openJpModal({{ $item->id }})"
                            class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-bps-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-bps-green-700">
                      <x-heroicon-o-plus class="h-3.5 w-3.5" />
                      Ajukan JP
                    </button>
                  @endif
                @else
                  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $status['done'] ? 'bg-bps-green-50 text-bps-green-700' : 'bg-bps-orange-50 text-bps-orange-700' }}">
                    {{ $status['done'] ? 'Sudah' : 'Belum' }}
                  </span>
                  @if($status['override']?->note)
                    <p class="mt-1 text-[11px] italic text-ink-500">Catatan: {{ $status['override']->note }}</p>
                  @endif
                @endif
              </div>

              @if($card['source_url'])
                <div class="mt-auto pt-4">
                  <a href="{{ $card['source_url'] }}"
                     class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-border-200 px-3 py-2 text-sm font-semibold text-ink-700 transition-colors hover:bg-surface-50">
                    Buka modul sumber
                    <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
                  </a>
                </div>
              @endif
            @endif
          </div>
        </article>
      @endforeach
    </div>
  </section>
@endif

@if($showJpModal)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeJpModal">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="relative my-8 w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
          <div>
            <h2 class="text-lg font-semibold text-ink-900">Ajukan {{ $this->jpItem?->unit_label ?? 'JP' }}</h2>
            <p class="text-xs text-ink-500">{{ $this->jpItem?->name }} · periode {{ $this->jpItem?->periodLabel((int) now()->timezone('Asia/Jakarta')->format('Y'), null) }}</p>
          </div>
          <button type="button" wire:click="closeJpModal" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
            <x-heroicon-o-x-mark class="h-5 w-5" />
          </button>
        </div>

        <form wire:submit="submitJp" class="space-y-4">
          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">Nama Kegiatan *</label>
            <input type="text" wire:model="jpTitle" maxlength="255" placeholder="Contoh: Workshop Statistik" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            @error('jpTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Kegiatan</label>
              <input type="date" wire:model="jpActivityDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
              @error('jpActivityDate') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Jumlah {{ $this->jpItem?->unit_label ?? 'JP' }} *</label>
              <input type="number" step="0.01" min="0.01" max="1000" wire:model="jpValue" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('jpValue') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">Bukti (PDF/Gambar, maks. 10 MB)</label>
            <input type="file" wire:model="jpFile" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-border-200 bg-surface-100/50 px-3 py-2 text-sm text-ink-800 file:mr-3 file:rounded-lg file:border-0 file:bg-bps-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white" />
            <div wire:loading wire:target="jpFile" class="mt-1 text-xs font-medium text-bps-blue-600">Mengunggah berkas...</div>
            @error('jpFile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
          </div>

          <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
            <button type="button" wire:click="closeJpModal" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-50">Batal</button>
            <button type="submit" class="rounded-lg bg-bps-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-green-700">Kirim Usulan</button>
          </div>
        </form>

        @if($this->mySubmissions->isNotEmpty())
          <div class="mt-5 border-t border-border-200 pt-4">
            <h3 class="text-sm font-semibold text-ink-900">Usulan Terakhir</h3>
            <ul class="mt-2 divide-y divide-border-200">
              @foreach($this->mySubmissions as $submission)
                <li class="flex items-center justify-between gap-2 py-2">
                  <div>
                    <p class="text-xs font-medium text-ink-800">{{ $submission->title }} · {{ (float) $submission->value }} {{ $this->jpItem?->unit_label ?? 'JP' }}</p>
                    <p class="text-[11px] {{ $submission->status === 'approved' ? 'text-bps-green-700' : ($submission->status === 'rejected' ? 'text-danger' : 'text-bps-orange-700') }}">
                      {{ $submission->status === 'approved' ? 'Disetujui' : ($submission->status === 'rejected' ? 'Ditolak' : 'Menunggu verifikasi') }}
                      @if($submission->review_note)
                        · {{ $submission->review_note }}
                      @endif
                    </p>
                  </div>
                  @if($submission->status === 'pending')
                    <button type="button" wire:click="cancelSubmission({{ $submission->id }})" wire:confirm="Batalkan usulan ini?" class="text-[11px] font-medium text-danger hover:underline">Batalkan</button>
                  @endif
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    </div>
  </div>
@endif
</div>
