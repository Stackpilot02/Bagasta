<x-portal.module-tabs module-key="kinerja" main-label="Sasaran & Realisasi Kinerja">
<div class="space-y-6">
  <section class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div>
        <label class="mb-1 block text-xs font-medium text-ink-500">Tahun</label>
        <input type="number" wire:model.live="year" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-medium text-ink-500">Triwulan</label>
        <select wire:model.live="quarter" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
          <option value="1">TW 1</option>
          <option value="2">TW 2</option>
          <option value="3">TW 3</option>
          <option value="4">TW 4</option>
        </select>
      </div>
      <div class="lg:col-span-2">
        <label class="mb-1 block text-xs font-medium text-ink-500">Sasaran Strategis</label>
        <select wire:model.live="strategicTargetId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
          <option value="">Pilih Sasaran Strategis</option>
          @foreach($this->targetList as $target)
          <option value="{{ $target['id'] }}">{{ $target['label'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="lg:col-span-2">
        <label class="mb-1 block text-xs font-medium text-ink-500">IKU</label>
        <select wire:model.live="performanceIndicatorId" @disabled($strategicTargetId === null) class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 disabled:bg-surface-100">
          <option value="">{{ $strategicTargetId ? 'Pilih IKU' : 'Pilih Sasaran Strategis terlebih dahulu' }}</option>
          @foreach($this->indicatorList as $indicator)
          <option value="{{ $indicator['id'] }}">{{ $indicator['label'] }}</option>
          @endforeach
        </select>
      </div>
      @if($this->availableTeamLeaders->count() > 0)
      <div class="lg:col-span-2">
        <label class="mb-1 block text-xs font-medium text-ink-500">Ketua Tim</label>
        <select wire:model.live="teamLeaderId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
          <option value="">Semua Ketua Tim</option>
          @foreach($this->availableTeamLeaders as $tl)
          <option value="{{ $tl->id }}">{{ $tl->name }}</option>
          @endforeach
        </select>
      </div>
      @endif
    </div>
    <p class="mt-4 text-xs text-ink-500">Pilih Sasaran Strategis dan IKU untuk menampilkan daftar Rincian Output yang perlu diisi.</p>
  </section>

  <section class="relative rounded-2xl border border-primary-200 bg-primary-50/30 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-primary-100 px-5 py-4">
      <div>
        <h2 class="text-base font-semibold text-ink-900">Kinerja Berbasis Rincian Output (RO)</h2>
        <p class="mt-1 text-xs text-ink-500">Setiap jenis isian memiliki baris dan ekspor Word sendiri.</p>
      </div>
      @if(auth()->user()->can('kinerja.manage_entries') && $strategicTargetId && $performanceIndicatorId)
      <button type="button" wire:click="openRoForm" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-3 py-2 text-xs font-medium text-white shadow-sm hover:bg-primary-800 focus:ring-2 focus:ring-primary-500 focus:outline-none">
        <span aria-hidden="true">+</span> Tambah RO
      </button>
      @endif
    </div>

    <div class="space-y-4 p-5">
      @if($performanceIndicatorId === null)
      <div class="rounded-xl border border-dashed border-primary-200 bg-white px-6 py-12 text-center">
        <p class="text-sm font-medium text-ink-700">Pilih IKU untuk melihat Rincian Output.</p>
        <p class="mt-1 text-xs text-ink-500">Daftar kegiatan, kendala, solusi, dan tindak lanjut akan tampil di sini.</p>
      </div>
      @else
      @forelse($this->periodOutputs as $periodOutput)
      <section id="performance-output-{{ $periodOutput->id }}" wire:key="period-output-{{ $periodOutput->id }}" class="rounded-xl border border-border-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-200 p-4">
          <div>
            <p class="text-xs font-medium uppercase tracking-wide text-primary-700">{{ $periodOutput->output->code }}</p>
            <h3 class="mt-1 font-semibold text-ink-900">{{ $periodOutput->output->name }}</h3>
            <p class="mt-1 text-xs text-ink-500">PIC: {{ $periodOutput->pic?->name ?? '-' }} · Batas waktu: {{ $periodOutput->follow_up_deadline?->format('d/m/Y') ?? '-' }}</p>
          </div>
          @if(auth()->user()->can('kinerja.manage_entries'))
          <button type="button" wire:click="openEditRoForm({{ $periodOutput->id }})" class="rounded-lg border border-border-200 px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-100">Edit PIC/Deadline</button>
          @endif
        </div>
        <div class="grid gap-4 p-4 lg:grid-cols-2">
          @foreach($this->performanceOutputTypes as $type => $label)
          <div class="rounded-lg border border-border-200 p-3">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
              <h4 class="text-sm font-semibold text-ink-800">{{ $label }}</h4>
              <div class="flex items-center gap-1.5">
                <button type="button" wire:click="exportOutputWord({{ $periodOutput->id }}, '{{ $type }}')" class="rounded-md border border-border-200 bg-white px-2 py-1 text-xs font-medium text-ink-700 hover:bg-surface-100">Word</button>
                @if(auth()->user()->can('kinerja.manage_entries'))
                <button type="button" wire:click="openItemForm({{ $periodOutput->id }}, '{{ $type }}')" class="rounded-md bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700 hover:bg-primary-100">Tambah Baris</button>
                @endif
              </div>
            </div>
            <div class="space-y-2">
              @forelse($periodOutput->entries->where('type', $type) as $item)
              <div wire:key="output-entry-{{ $item->id }}" class="rounded-md border border-border-100 bg-surface-50 p-2.5">
                <p class="whitespace-pre-line text-sm text-ink-700">{{ $item->content }}</p>
                <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                  <span class="text-ink-400">{{ $item->evidences->count() }} bukti</span>
                  <div class="flex gap-1">
                    <button type="button" wire:click="openItemDetail({{ $item->id }})" class="rounded px-2 py-1 text-primary-700 hover:bg-primary-50">Lihat</button>
                    @if(auth()->user()->can('kinerja.manage_entries'))
                    <button type="button" wire:click="openEditItemForm({{ $item->id }})" class="rounded px-2 py-1 text-ink-600 hover:bg-surface-100">Edit</button>
                    <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="Hapus baris ini?" class="rounded px-2 py-1 text-red-600 hover:bg-red-50">Hapus</button>
                    @endif
                  </div>
                </div>
              </div>
              @empty
              <p class="text-xs text-ink-400">Belum ada isian.</p>
              @endforelse
            </div>
          </div>
          @endforeach
        </div>
      </section>
      @empty
      <p class="rounded-lg border border-dashed border-border-300 bg-white p-8 text-center text-sm text-ink-500">Belum ada RO untuk IKU, periode, dan Ketua Tim yang dipilih.</p>
      @endforelse
      @endif
    </div>
  </section>

  <section class="rounded-2xl border border-border-200 bg-white shadow-sm">
    <div class="border-b border-border-200 px-5 py-4">
      <h2 class="text-base font-semibold text-ink-900">Rekap Isian Terisi</h2>
      <p class="mt-1 text-xs text-ink-500">Ringkasan RO yang sudah memiliki isian pada {{ $year }} · TW {{ $quarter }}.</p>
    </div>
    <div class="space-y-4 p-5">
      @forelse(collect($this->filledOutputRecap)->groupBy('indicator_id') as $indicatorRecap)
      @php($firstRecap = $indicatorRecap->first())
      <div>
        <h3 class="mb-2 text-sm font-semibold text-ink-800">{{ $firstRecap['indicator_code'] }} · {{ $firstRecap['indicator_name'] }}</h3>
        <div class="space-y-2">
          @foreach($indicatorRecap as $recap)
          <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border-200 p-3">
            <div class="min-w-0">
              <p class="text-xs font-medium text-primary-700">{{ $recap['output_code'] }}</p>
              <p class="text-sm font-semibold text-ink-900">{{ $recap['output_name'] }}</p>
              <p class="mt-0.5 text-xs text-ink-500">PIC: {{ $recap['pic_name'] ?? '-' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
              @foreach($recap['counts'] as $type => $count)
              <span class="rounded-full border px-2 py-0.5 text-xs tabular-nums {{ $count > 0 ? 'border-primary-200 bg-primary-50 font-semibold text-primary-700' : 'border-border-200 text-ink-400' }}">
                {{\App\Domain\Performance\Support\PerformanceOutputEntryType::shortLabel($type)}} {{ $count }}
              </span>
              @endforeach
            </div>
            <button type="button" wire:click="openRecapRo({{ $recap['period_output_id'] }})" class="rounded-md bg-primary-50 px-2.5 py-1.5 text-xs font-medium text-primary-700 hover:bg-primary-100">Buka RO</button>
          </div>
          @endforeach
        </div>
      </div>
      @empty
      <p class="rounded-lg border border-dashed border-border-300 bg-surface-50 p-6 text-center text-sm text-ink-500">Belum ada isian pada filter yang dipilih.</p>
      @endforelse
    </div>
  </section>

  @script
  <script>
    $wire.on('scroll-to-performance-output', ({ id }) => {
      requestAnimationFrame(() => document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    });
  </script>
  @endscript

  @if($showRoForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeRoForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <form wire:submit="saveRo" class="w-full max-w-xl space-y-5 rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-border-200 pb-3">
          <h2 class="text-lg font-semibold text-ink-900">{{ $editingPeriodOutputId ? 'Edit PIC dan Batas Waktu RO' : 'Tambah RO ke Lembar Kerja' }}</h2>
          <button type="button" wire:click="closeRoForm" class="text-ink-400 hover:text-ink-800" aria-label="Tutup">✕</button>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Rincian Output (RO) *</label>
          <select wire:model="formOutputId" required class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
            <option value="">Pilih RO</option>
            @foreach($this->availableOutputs as $output)<option value="{{ $output->id }}">{{ $output->code }} — {{ $output->name }}</option>@endforeach
          </select>
          @error('formOutputId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">PIC RO *</label>
          <select wire:model="formPicId" required class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
            <option value="">Pilih PIC</option>
            @foreach($this->pics as $pic)<option value="{{ $pic->id }}">{{ $pic->name }} ({{ $pic->nip }})</option>@endforeach
          </select>
          @error('formPicId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Batas Waktu Rencana Tindak Lanjut</label>
          <input type="date" wire:model="formRoDeadline" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
          @error('formRoDeadline')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
          <button type="button" wire:click="closeRoForm" class="rounded-lg border border-border-200 px-4 py-2 text-sm">Batal</button>
          <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white">Simpan RO</button>
        </div>
      </form>
    </div>
  </div>
  @endif

  @if($showItemForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeItemForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <form wire:submit="saveItem" class="w-full max-w-2xl space-y-5 rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-border-200 pb-3">
          <h2 class="text-lg font-semibold text-ink-900">{{ $editingItemId ? 'Edit' : 'Tambah' }} {{ $this->performanceOutputTypes[$itemType] ?? 'Isian Kinerja' }}</h2>
          <button type="button" wire:click="closeItemForm" class="text-ink-400 hover:text-ink-800" aria-label="Tutup">✕</button>
        </div>
        <p class="text-xs text-ink-500">Rencana tindak lanjut triwulan sebelumnya diisi manual untuk periode ini.</p>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">{{ $this->performanceOutputTypes[$itemType] ?? 'Isian' }} *</label>
          <textarea wire:model="formItemContent" rows="4" required class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
          @error('formItemContent')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Bukti Dukung</label>
          <input type="file" wire:model="newItemEvidenceFiles" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
          <p class="mt-1 text-xs text-ink-400">Maksimal 10 MB per file. Gambar dan dokumen dapat diunggah.</p>
          @error('newItemEvidenceFiles.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
          <button type="button" wire:click="closeItemForm" class="rounded-lg border border-border-200 px-4 py-2 text-sm">Batal</button>
          <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white">Simpan Baris</button>
        </div>
      </form>
    </div>
  </div>
  @endif

  @if($this->viewingItem)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeItemDetail">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="w-full max-w-2xl space-y-4 rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-border-200 pb-3">
          <h2 class="text-lg font-semibold text-ink-900">{{ $this->performanceOutputTypes[$this->viewingItem->type] ?? 'Detail Isian' }}</h2>
          <button type="button" wire:click="closeItemDetail" class="text-ink-400 hover:text-ink-800" aria-label="Tutup">✕</button>
        </div>
        <p class="whitespace-pre-line text-sm text-ink-700">{{ $this->viewingItem->content }}</p>
        <div class="space-y-2">
          @foreach($this->viewingItem->evidences as $evidence)
          <div class="flex items-center justify-between rounded-lg border border-border-200 p-3">
            <span class="text-sm">{{ $evidence->file?->original_name ?? $evidence->title ?? $evidence->external_url }}</span>
            <div class="flex gap-2">
              @if($evidence->file)<a class="text-xs text-primary-700" href="{{ route('performance.output-evidence.download', $evidence->id) }}">Unduh</a>@endif
              @if(auth()->user()->can('kinerja.manage_entries'))<button type="button" wire:click="deleteItemEvidence({{ $evidence->id }})" wire:confirm="Hapus bukti ini?" class="text-xs text-red-600">Hapus</button>@endif
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
  @endif

  <div wire:loading.flex wire:target="year, quarter, strategicTargetId, performanceIndicatorId, teamLeaderId" class="fixed inset-0 z-40 hidden items-center justify-center bg-white/60 backdrop-blur-[1px]">
    <div class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 shadow-md">Memuat data kinerja...</div>
  </div>

  @push('scripts')
  <script>
    window.addEventListener('toast', (event) => {
      const notification = document.createElement('div');
      notification.className = 'fixed bottom-4 right-4 z-[100] rounded-lg bg-ink-900 px-4 py-3 text-sm font-medium text-white shadow-xl';
      notification.textContent = event.detail.message || 'Operasi berhasil.';
      document.body.appendChild(notification);
      setTimeout(() => notification.remove(), 3000);
    });
  </script>
  @endpush
</div>
</x-portal.module-tabs>
