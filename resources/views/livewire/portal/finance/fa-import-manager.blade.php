@php($canManage = auth()->user()?->hasAnyPermission(['keuangan.manage', 'system.manage_users']))
<div class="space-y-6">
  <div class="rounded-xl border border-bps-green-500/20 bg-bps-green-50/30 p-4 text-sm text-ink-700">
    Unggah FA asli (.xlsx), periksa hasil ekstraksi, lalu simpan sebagai draf atau terbitkan setelah benar.
  </div>

  @if ($canManage)
    <form wire:submit="importFile" class="flex flex-wrap items-end gap-3 rounded-xl border border-border-200 bg-white p-4">
      <div class="min-w-[260px] flex-1">
        <p class="mb-1 text-sm font-medium text-ink-700">Berkas FA asli</p>
        <label
          for="faUpload"
          class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-lg border border-dashed border-border-300 bg-surface-100/60 px-3 py-2 transition-colors hover:border-bps-green-500 hover:bg-bps-green-50/40"
        >
          <span class="truncate text-sm text-ink-700">{{ $faUpload?->getClientOriginalName() ?? 'Pilih berkas .xlsx' }}</span>
          <span class="shrink-0 rounded-md bg-bps-green-600 px-2.5 py-1 text-xs font-semibold text-white">Telusuri</span>
          <input id="faUpload" type="file" wire:model="faUpload" accept=".xlsx" class="absolute h-px w-px overflow-hidden opacity-0" />
        </label>
        @error('faUpload') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <button type="submit" class="rounded-lg bg-bps-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-green-700">Unggah &amp; Periksa</button>
    </form>
  @endif

  @if ($currentImportId)
    @php($editable = $isDraft && $canManage)
    <section class="rounded-xl border border-border-200 bg-white p-4 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="font-semibold text-ink-900">Pratinjau: {{ $selectedPeriodLabel }}</h3>
          <p class="text-xs text-ink-500">Snapshot #{{ $currentImportId }} · Baris aktif: {{ collect($rows)->where('is_included', true)->count() }} dari {{ count($rows) }}</p>
        </div>
        @if ($editable)
          <div class="flex gap-2">
            <button type="button" wire:click="addRow" class="rounded-lg border border-border-200 px-3 py-2 text-xs font-semibold text-ink-700 hover:bg-surface-100">+ Tambah baris</button>
            <button type="button" wire:click="saveDraft" class="rounded-lg border border-bps-blue-500 px-3 py-2 text-xs font-semibold text-bps-blue-700 hover:bg-bps-blue-50">Simpan draf</button>
            <button type="button" wire:click="publish" class="rounded-lg bg-bps-green-600 px-3 py-2 text-xs font-semibold text-white hover:bg-bps-green-700">Terbitkan</button>
          </div>
        @endif
      </div>

      <div class="grid gap-3 sm:grid-cols-4">
        @php($includedTotals = $this->includedTotals)
        <div class="mb-4 rounded-xl border border-bps-green-500/20 bg-bps-green-50/30 p-3 sm:col-span-4">
          <p class="text-xs font-semibold text-ink-700">Jumlah baris Pakai ({{ $includedTotals['jumlah'] }} baris) <span class="font-normal text-ink-500">— angka ini yang dipakai card dashboard saat snapshot aktif</span></p>
          @if ($includedTotals['jumlah'] === 0)
            <p class="mt-1 text-xs font-medium text-bps-orange-700">Tidak ada baris Pakai; card dashboard memakai total tersimpan snapshot.</p>
          @endif
          <div class="mt-2 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
            <div>
              <span class="text-ink-500">Pagu</span>
              <div data-testid="included-pagu" class="font-mono font-semibold text-ink-900">Rp {{ number_format($includedTotals['pagu'], 0, ',', '.') }}</div>
            </div>
            <div>
              <span class="text-ink-500">Realisasi</span>
              <div data-testid="included-realisasi" class="font-mono font-semibold text-ink-900">Rp {{ number_format($includedTotals['realisasi'], 0, ',', '.') }}</div>
            </div>
            <div>
              <span class="text-ink-500">Sisa</span>
              <div data-testid="included-sisa" class="font-mono font-semibold text-ink-900">Rp {{ number_format($includedTotals['sisa'], 0, ',', '.') }}</div>
            </div>
            <div>
              <span class="text-ink-500">Persentase</span>
              <div data-testid="included-persentase" class="font-mono font-semibold text-ink-900">{{ number_format($includedTotals['persentase'], 2, ',', '.') }}%</div>
            </div>
          </div>
        </div>
        @foreach ([['Pagu', 'total_pagu'], ['Realisasi', 'total_realisasi'], ['Persentase', 'total_persentase'], ['Sisa', 'total_sisa']] as [$label, $key])
          <label class="text-xs font-semibold text-ink-500">{{ $label }}
            <input type="number" step="0.01" wire:model="totals.{{ $key }}" @if (! $editable) disabled @endif class="mt-1 w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
          </label>
        @endforeach
      </div>

      <div class="mt-4 overflow-x-auto">
        <table class="min-w-[1100px] w-full text-left text-xs text-ink-700">
          <thead><tr class="border-b border-border-200 font-semibold uppercase text-ink-500"><th class="px-2 py-2">Pakai</th><th>Kode</th><th>Uraian</th><th>Level</th><th class="text-right">Pagu</th><th class="text-right">Realisasi s.d.</th><th class="text-right">%</th><th class="text-right">Sisa</th><th>Aksi</th></tr></thead>
          <tbody>
            @foreach ($rows as $index => $row)
              @php($alert = \App\Domain\Finance\Support\RealizationAlert::level((float) ($row['persentase'] ?? 0)))
              <tr class="border-b border-border-200 last:border-0 {{ $alert === 'red' ? 'bg-danger/5' : ($alert === 'orange' ? 'bg-bps-orange-50/50' : '') }}">
                <td class="px-2 py-2"><input type="checkbox" wire:model.live="rows.{{ $index }}.is_included" @if (! $editable) disabled @endif /></td>
                <td class="px-2 py-2"><input wire:model="rows.{{ $index }}.code" @if (! $editable) disabled @endif class="w-28 rounded border-border-200 px-2 py-1 text-xs" /></td>
                <td class="px-2 py-2"><input wire:model="rows.{{ $index }}.label" @if (! $editable) disabled @endif class="min-w-[260px] rounded border-border-200 px-2 py-1 text-xs" /></td>
                <td class="px-2 py-2">{{ $row['level'] }}</td>
                <td class="px-2 py-2 text-right"><input type="number" wire:model="rows.{{ $index }}.pagu_revisi" @if (! $editable) disabled @endif class="w-32 rounded border-border-200 px-2 py-1 text-right text-xs" /></td>
                <td class="px-2 py-2 text-right">Rp {{ number_format((float) ($row['realisasi_kumulatif'] ?? 0), 0, ',', '.') }}</td>
                <td class="px-2 py-2 text-right font-semibold">{{ number_format((float) ($row['persentase'] ?? 0), 2, ',', '.') }}%</td>
                <td class="px-2 py-2 text-right">Rp {{ number_format((float) ($row['sisa'] ?? 0), 0, ',', '.') }}</td>
                <td class="px-2 py-2">@if($alert)<span class="rounded-full px-2 py-1 text-[10px] font-semibold {{ $alert === 'red' ? 'bg-danger/10 text-danger' : 'bg-bps-orange-100 text-bps-orange-700' }}">{{ \App\Domain\Finance\Support\RealizationAlert::label($alert) }}</span>@endif @if ($editable)<button wire:click="removeRow({{ $index }})" type="button" class="ml-1 text-danger">Hapus</button>@endif</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif

  <section class="rounded-xl border border-border-200 bg-white p-4 shadow-sm">
    <h3 class="font-semibold text-ink-900">Riwayat Impor FA {{ $year }}</h3>
    <div class="mt-3 overflow-x-auto"><table class="min-w-full text-left text-sm"><thead><tr class="border-b border-border-200 text-xs uppercase text-ink-500"><th class="py-2">Periode</th><th>Versi</th><th>Status</th><th>Oleh</th><th>Waktu</th><th>Aksi</th></tr></thead><tbody>
      @forelse($history as $item)
        <tr class="border-b border-border-200 last:border-0"><td class="py-2">{{ $item['period_label'] }}</td><td>{{ $item['version'] }}</td><td>{{ strtoupper($item['status']) }}</td><td>{{ $item['uploader']['name'] ?? $item['uploader']['username'] ?? '-' }}</td><td>{{ \Illuminate\Support\Carbon::parse($item['created_at'])->format('d M Y H:i') }}</td><td class="space-x-2"><button type="button" wire:click="loadImport({{ $item['id'] }})" class="text-bps-blue-700">Lihat</button>@if ($canManage)<button type="button" wire:click="duplicate({{ $item['id'] }})" class="text-bps-orange-700">Duplikat</button>@if($item['status'] === 'archived')<button type="button" wire:click="activate({{ $item['id'] }})" class="text-bps-green-700">Jadikan aktif</button>@endif @endif</td></tr>
      @empty
        <tr><td colspan="6" class="py-6 text-center text-ink-500">Belum ada riwayat impor.</td></tr>
      @endforelse
    </tbody></table></div>
    <p class="mt-4 text-xs italic text-ink-500">untuk melihat detailnya silahkan buka FA detail terbaru</p>
  </section>
</div>
