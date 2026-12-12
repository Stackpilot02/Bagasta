<x-portal.module-tabs module-key="kinerja" main-label="Sasaran & Realisasi Kinerja">
<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="grid w-full grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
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
        @if($this->availableTeamLeaders->count() > 0)
        <div class="col-span-2">
          <label class="mb-1 block text-xs font-medium text-ink-500">Ketua Tim</label>
          <select wire:model.live="teamLeaderId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua Ketua Tim</option>
            @foreach($this->availableTeamLeaders as $tl)
            <option value="{{ $tl->id }}">{{ $tl->name }}</option>
            @endforeach
          </select>
        </div>
        @endif
        <div class="col-span-2">
          <label class="mb-1 block text-xs font-medium text-ink-500">Sasaran Strategis</label>
          <select wire:model.live="strategicTargetId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua</option>
            @foreach($this->targetList as $target)
            <option value="{{ $target['id'] }}">{{ $target['label'] }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-span-2">
          <label class="mb-1 block text-xs font-medium text-ink-500">IKU</label>
          <select wire:model.live="performanceIndicatorId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua</option>
            @foreach($this->indicatorList as $indicator)
            <option value="{{ $indicator['id'] }}">{{ $indicator['label'] }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-span-2 sm:col-span-4">
          <label class="mb-1 block text-xs font-medium text-ink-500">Cari Aktivitas, IKU, atau PIC</label>
          <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Cari data..." />
        </div>
      </div>

      <div class="flex shrink-0 gap-2">
        @if(auth()->user()->can('kinerja.manage_entries'))
        <button type="button" wire:click="openRoForm" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800 focus:ring-2 focus:ring-primary-500 focus:outline-none">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
          Tambah RO
        </button>
        @endif
        <button type="button" wire:click="exportWord" class="inline-flex items-center gap-2 rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 shadow-sm hover:bg-surface-100 focus:ring-2 focus:ring-primary-500 focus:outline-none">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
          Export Word
        </button>
        <button type="button" wire:click="exportZip" class="inline-flex items-center gap-2 rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 shadow-sm hover:bg-surface-100 focus:ring-2 focus:ring-primary-500 focus:outline-none">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
          Export ZIP
        </button>
        <button type="button" wire:click="openCreateForm" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800 focus:ring-2 focus:ring-primary-500 focus:outline-none">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
          Tambah Kinerja
        </button>
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-primary-200 bg-primary-50/30 shadow-sm relative">
    <div class="flex items-center justify-between border-b border-primary-100 px-5 py-4">
      <div>
        <h2 class="text-base font-semibold text-ink-900">Kinerja Berbasis Rincian Output (RO)</h2>
        <p class="mt-1 text-xs text-ink-500">Pengisian kegiatan, kendala, solusi, dan tindak lanjut dilakukan per RO.</p>
      </div>
    </div>
    <div class="space-y-4 p-5">
      @forelse($this->periodOutputs as $periodOutput)
      <section wire:key="period-output-{{ $periodOutput->id }}" class="rounded-xl border border-border-200 bg-white shadow-sm">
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
            <div class="mb-2 flex items-center justify-between gap-2">
              <h4 class="text-sm font-semibold text-ink-800">{{ $label }}</h4>
              @if(auth()->user()->can('kinerja.manage_entries'))
              <button type="button" wire:click="openItemForm({{ $periodOutput->id }}, '{{ $type }}')" class="rounded-md bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700 hover:bg-primary-100">Tambah Baris</button>
              @endif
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
        <div class="flex flex-wrap justify-end gap-2 border-t border-border-200 p-4">
          @foreach($this->performanceOutputTypes as $type => $label)
          <button type="button" wire:click="exportOutputWord({{ $periodOutput->id }}, '{{ $type }}')" class="rounded-lg border border-border-200 px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-100">Word {{ $label }}</button>
          <button type="button" wire:click="exportOutputZip({{ $periodOutput->id }}, '{{ $type }}')" class="rounded-lg border border-border-200 px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-surface-100">ZIP {{ $label }}</button>
          @endforeach
        </div>
      </section>
      @empty
      <p class="rounded-lg border border-dashed border-border-300 bg-white p-8 text-center text-sm text-ink-500">Belum ada RO untuk periode dan filter ini.</p>
      @endforelse
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white shadow-sm relative">
    <div wire:loading.flex wire:target="year, quarter, teamLeaderId, strategicTargetId, performanceIndicatorId, search" class="absolute inset-0 z-20 items-center justify-center bg-white/70 backdrop-blur-[1px] rounded-2xl">
      <div class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-medium text-ink-700 shadow-md border border-border-200">
        <svg class="h-4 w-4 animate-spin text-primary-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
        <span>Memuat data kinerja...</span>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-border-200 text-sm text-left">
        <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
          <tr>
            <th class="px-4 py-3">No/Kode</th>
            <th class="px-4 py-3">Sasaran Strategis</th>
            <th class="px-4 py-3">IKU</th>
            <th class="px-4 py-3 max-w-xs">Aktivitas</th>
            <th class="px-4 py-3 max-w-xs">Kendala</th>
            <th class="px-4 py-3 max-w-xs">Solusi</th>
            <th class="px-4 py-3 max-w-xs">Rencana TL</th>
            <th class="px-4 py-3">PIC</th>
            <th class="px-4 py-3">Batas Waktu</th>
            <th class="px-4 py-3">Bukti</th>
            <th class="px-4 py-3">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @forelse($this->entries as $entry)
          <tr wire:click="openDetail({{ $entry->id }})" class="cursor-pointer hover:bg-surface-100 transition-colors duration-150">
            <td class="px-4 py-3 font-medium text-ink-800">
              <div class="max-w-[120px] truncate" title="{{ $entry->strategicTarget->code }}">{{ $entry->strategicTarget->code }}</div>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="max-w-[200px] line-clamp-2" title="{{ $entry->strategicTarget->name }}">{{ $entry->strategicTarget->name }}</div>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="max-w-[200px] line-clamp-2" title="{{ $entry->indicator->name }}">{{ $entry->indicator->name }}</div>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="max-w-[250px] line-clamp-2" title="{{ $entry->activity_text }}">{{ $entry->activity_text }}</div>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="max-w-[200px] line-clamp-2" title="{{ $entry->obstacle_text ?? '-' }}">{{ $entry->obstacle_text ?? '-' }}</div>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="max-w-[200px] line-clamp-2" title="{{ $entry->solution_text ?? '-' }}">{{ $entry->solution_text ?? '-' }}</div>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="max-w-[200px] line-clamp-2" title="{{ $entry->follow_up_plan ?? '-' }}">{{ $entry->follow_up_plan ?? '-' }}</div>
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap gap-1">
                @foreach($entry->pics->take(2) as $pic)
                <span class="inline-block rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-800">{{ Str::words($pic->name, 1, '.') }}</span>
                @endforeach
                @if($entry->pics->count() > 2)
                <span class="inline-block rounded-md bg-surface-100 px-2 py-0.5 text-xs font-medium text-ink-600">+{{ $entry->pics->count() - 2 }}</span>
                @endif
              </div>
            </td>
            <td class="px-4 py-3 whitespace-nowrap font-mono text-xs tabular-nums text-ink-700">
              {{ $entry->follow_up_deadline ? $entry->follow_up_deadline->format('d/m/Y') : '-' }}
            </td>
            <td class="px-4 py-3 text-ink-700">
              <span class="inline-flex items-center gap-1 rounded-md bg-surface-100 px-2 py-0.5 text-xs font-medium text-ink-700">
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                {{ $entry->evidences->count() }}
              </span>
            </td>
            <td class="px-4 py-3 text-ink-700">
              <div class="flex gap-1" @click.stop>
                <button type="button" wire:click="openDetail({{ $entry->id }})" class="inline-flex items-center justify-center rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-ink-800" title="Detail">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </button>
                <button type="button" wire:click.stop="openEditForm({{ $entry->id }})" class="inline-flex items-center justify-center rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-ink-800" title="Edit">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                </button>
                <button type="button" wire:click.stop="deleteEntry({{ $entry->id }})" x-data="{ confirmDelete: false }" x-on:click.prevent="if(await confirm('Apakah Anda yakin ingin menghapus data ini?')) { $wire.deleteEntry({{ $entry->id }}) }" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-500 hover:bg-red-50 hover:text-red-700" title="Hapus">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
              </div>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="11" class="px-4 py-16 text-center text-sm text-ink-500">
              <div class="flex flex-col items-center gap-3">
                <svg class="h-12 w-12 text-ink-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                <p>Belum ada data kinerja untuk periode ini.</p>
                <button type="button" wire:click="openCreateForm" class="mt-2 inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                  Tambah Kinerja
                </button>
              </div>
            </td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="border-t border-border-200 px-4 py-3">
      {{ $this->entries->links() }}
    </div>
  </div>

  <!-- Form Modal -->
  @if($showForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeFormAction">
    <div class="flex min-h-full items-center justify-center p-4" wire:click.self="closeFormAction">
      <div class="relative w-full max-w-4xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl" wire:click.stop>
        <div class="mb-6 flex items-center justify-between border-b border-border-200 pb-4">
          <h2 class="text-lg font-semibold text-ink-900">{{ $editingEntryId ? 'Edit Kinerja' : 'Tambah Kinerja Baru' }}</h2>
          <button type="button" wire:click="closeFormAction" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>

        <form wire:submit="saveEntry" class="space-y-6">
          <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Sasaran Strategis *</label>
              <select wire:model.live="formTargetId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required>
                <option value="">Pilih Sasaran Strategis</option>
                @foreach($this->targetList as $target)
                <option value="{{ $target['id'] }}">{{ $target['label'] }}</option>
                @endforeach
              </select>
              @error('formTargetId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Indikator Kinerja Utama (IKU) *</label>
              <select wire:model.live="formIndicatorId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required>
                <option value="">Pilih IKU</option>
                @foreach($this->indicatorList as $indicator)
                <option value="{{ $indicator['id'] }}">{{ $indicator['label'] }}</option>
                @endforeach
              </select>
              @error('formIndicatorId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">Aktivitas yang Dilakukan di TW *</label>
            <textarea wire:model="formActivity" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required></textarea>
            @error('formActivity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>

          <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Kendala yang Dihadapi</label>
              <textarea wire:model="formObstacle" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"></textarea>
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Solusi yang Dilakukan</label>
              <textarea wire:model="formSolution" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"></textarea>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Rencana Tindak Lanjut</label>
              <textarea wire:model="formFollowUpPlan" rows="2" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"></textarea>
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Batas Waktu Tindak Lanjut</label>
              <input type="date" wire:model="formDeadline" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">PIC Tindak Lanjut</label>
            <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-border-200 p-3">
              @foreach($this->pics as $pic)
              <label wire:key="pic-{{ $pic->id }}" class="flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" wire:model="formPics" value="{{ $pic->id }}" class="rounded border-border-300 text-primary-600 focus:ring-primary-500" />
                {{ $pic->name }} <span class="text-xs text-ink-400">({{ $pic->nip }})</span>
              </label>
              @endforeach
              @error('formPics') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-ink-500">Bukti Dukung (File baru)</label>
            <input type="file" wire:model="newEvidenceFiles" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
            <p class="mt-1 text-xs text-ink-400">Maks 10MB per file. Format: PDF, DOCX, XLSX, JPG, PNG</p>
            @error('newEvidenceFiles') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>

          <div class="flex justify-end gap-3 border-t border-border-200 pt-4">
            <button type="button" wire:click="closeFormAction" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-primary-700 px-5 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800 disabled:opacity-50">
              <span wire:loading.remove wire:target="saveEntry">Simpan</span>
              <span wire:loading wire:target="saveEntry">Menyimpan...</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif

  @if($showRoForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeRoForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <form wire:submit="saveRo" class="w-full max-w-xl space-y-5 rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-border-200 pb-3">
          <h2 class="text-lg font-semibold text-ink-900">{{ $editingPeriodOutputId ? 'Edit PIC dan Batas Waktu RO' : 'Tambah RO ke Lembar Kerja' }}</h2>
          <button type="button" wire:click="closeRoForm" class="text-ink-400 hover:text-ink-800" aria-label="Tutup">✕</button>
        </div>
        @if($this->targetList)
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Sasaran Strategis</label>
          <select wire:model.live="formTargetId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
            <option value="">Pilih Sasaran Strategis</option>
            @foreach($this->targetList as $target)<option value="{{ $target['id'] }}">{{ $target['label'] }}</option>@endforeach
          </select>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">IKU</label>
          <select wire:model.live="formIndicatorId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
            <option value="">Pilih IKU</option>
            @foreach($this->indicatorList as $indicator)<option value="{{ $indicator['id'] }}">{{ $indicator['label'] }}</option>@endforeach
          </select>
        </div>
        @endif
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
              @if($evidence->file)
              <a class="text-xs text-primary-700" href="{{ route('performance.output-evidence.download', $evidence->id) }}">Unduh</a>
              @endif
              @if(auth()->user()->can('kinerja.manage_entries'))
              <button type="button" wire:click="deleteItemEvidence({{ $evidence->id }})" wire:confirm="Hapus bukti ini?" class="text-xs text-red-600">Hapus</button>
              @endif
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
  @endif

  <!-- Detail Drawer -->
  @if($showDetail && $this->viewingEntry)
  <div class="fixed inset-0 z-50 overflow-hidden bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeDetail">
    <div class="absolute inset-y-0 right-0 flex w-full max-w-2xl" wire:click.stop>
      <div class="h-full w-full bg-white shadow-2xl flex flex-col">
        <div class="flex items-center justify-between border-b border-border-200 px-6 py-4">
          <h2 class="text-lg font-semibold text-ink-900">Detail Kinerja</h2>
          <button type="button" wire:click="closeDetail" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>

        <div class="flex-1 overflow-y-auto p-6 space-y-6">
          <div class="rounded-lg bg-surface-100 p-4">
            <dl class="grid grid-cols-2 gap-4 text-sm">
              <div>
                <dt class="font-medium text-ink-500">No/Kode</dt>
                <dd class="mt-1 text-ink-900">{{ $this->viewingEntry->strategicTarget->code }}</dd>
              </div>
              <div>
                <dt class="font-medium text-ink-500">Triwulan</dt>
                <dd class="mt-1 text-ink-900">TW {{ $this->viewingEntry->period->quarter }} - {{ $this->viewingEntry->period->year }}</dd>
              </div>
              <div>
                <dt class="font-medium text-ink-500">Sasaran Strategis</dt>
                <dd class="mt-1 text-ink-900">{{ $this->viewingEntry->strategicTarget->name }}</dd>
              </div>
              <div>
                <dt class="font-medium text-ink-500">Indikator Kinerja Utama (IKU)</dt>
                <dd class="mt-1 text-ink-900">{{ $this->viewingEntry->indicator->name }}</dd>
              </div>
              <div>
                <dt class="font-medium text-ink-500">Ketua Tim</dt>
                <dd class="mt-1 text-ink-900">{{ $this->viewingEntry->period->teamLeader?->name }}</dd>
              </div>
              <div>
                <dt class="font-medium text-ink-500">Batas Waktu Tindak Lanjut</dt>
                <dd class="mt-1 text-ink-900">{{ $this->displayDeadline }}</dd>
              </div>
            </dl>
          </div>

          <div>
            <h3 class="mb-2 text-sm font-semibold text-ink-700">Aktivitas yang Dilakukan di TW</h3>
            <p class="text-sm text-ink-800 whitespace-pre-line">{{ $this->viewingEntry->activity_text }}</p>
          </div>

          <div class="grid grid-cols-2 gap-6">
            <div>
              <h3 class="mb-2 text-sm font-semibold text-ink-700">Kendala</h3>
              <p class="text-sm text-ink-800 whitespace-pre-line">{{ $this->viewingEntry->obstacle_text ?? '-' }}</p>
            </div>
            <div>
              <h3 class="mb-2 text-sm font-semibold text-ink-700">Solusi</h3>
              <p class="text-sm text-ink-800 whitespace-pre-line">{{ $this->viewingEntry->solution_text ?? '-' }}</p>
            </div>
          </div>

          <div>
            <h3 class="mb-2 text-sm font-semibold text-ink-700">Rencana Tindak Lanjut</h3>
            <p class="text-sm text-ink-800 whitespace-pre-line">{{ $this->viewingEntry->follow_up_plan ?? '-' }}</p>
          </div>

          <div>
            <h3 class="mb-2 text-sm font-semibold text-ink-700">PIC Tindak Lanjut</h3>
            <div class="flex flex-wrap gap-2">
              @forelse($this->viewingEntry->pics as $pic)
              <span class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-800 ring-1 ring-inset ring-primary-600/20">{{ $pic->name }} ({{ $pic->nip }})</span>
              @empty
              <span class="text-xs text-ink-400">-</span>
              @endforelse
            </div>
          </div>

          <div>
            <h3 class="mb-2 text-sm font-semibold text-ink-700">Bukti Dukung</h3>
            @forelse($this->viewingEntry->evidences as $evidence)
            <div class="flex items-center justify-between rounded-lg border border-border-200 p-3">
              <div class="flex items-center gap-3 min-w-0">
                @if($evidence->external_url)
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-blue-50 text-blue-600">
                  <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5m3.5-1.5a4 4 0 010-5.656l3-3a4 4 0 015.656 5.656l-1.5 1.5" /></svg>
                </div>
                @elseif(in_array(strtolower($evidence->file->extension ?? ''), ['jpg', 'jpeg', 'png', 'gif']))
                <div class="h-10 w-10 shrink-0 overflow-hidden rounded border border-border-200">
                  <img src="{{ route('performance.evidence.download', $evidence->id) }}" alt="" class="h-full w-full object-cover" />
                </div>
                @else
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-red-50 text-red-600">
                  <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 012-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                </div>
                @endif
                <div class="min-w-0">
                  <div class="truncate text-sm font-medium text-ink-800">{{ $evidence->external_url ? ($evidence->title ?: 'Bukti dukung eksternal') : $evidence->file?->original_name }}</div>
                  <div class="truncate text-xs text-ink-400">{{ $evidence->external_url ?: strtoupper($evidence->file?->extension ?? '') }}</div>
                </div>
              </div> <div class="flex shrink-0 items-center gap-1">
                @if($evidence->external_url)
                  <a href="{{ $evidence->external_url }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-lg p-1.5 text-primary-600 hover:bg-primary-50 hover:text-primary-800" title="Buka tautan">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                  </a>
                @elseif($evidence->file)
                  <x-portal.file-actions :file="$evidence->file" :download-url="route('performance.evidence.download', $evidence->id)" ukuran="xs" />
                @endif
                <button type="button" wire:click="deleteEvidence({{ $evidence->id }})" onclick="return confirm('Hapus bukti ini?')" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-500 hover:bg-red-50 hover:text-red-700" title="Hapus">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
              </div>
            </div>
            @empty
            <p class="text-xs text-ink-400">Tidak ada bukti dukung.</p>
            @endforelse
          </div>
        </div>

        <div class="border-t border-border-200 px-6 py-4">
          <div class="flex justify-end gap-3">
            <button type="button" wire:click="openEditForm({{ $this->viewingEntry->id }})" class="inline-flex items-center gap-2 rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 shadow-sm hover:bg-surface-100">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
              Edit
            </button>
            <button type="button" wire:click="closeDetail" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Tutup</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif

  @push('scripts')
  <script>
    window.addEventListener('toast', (event) => {
      const message = event.detail.message || 'Operasi berhasil.';
      const notification = document.createElement('div');
      notification.className = 'fixed bottom-4 right-4 z-[100] rounded-lg bg-ink-900 px-4 py-3 text-sm font-medium text-white shadow-xl transition-all duration-300 translate-y-4 opacity-0';
      notification.textContent = message;
      document.body.appendChild(notification);

      requestAnimationFrame(() => {
        notification.classList.remove('translate-y-4', 'opacity-0');
      });

      setTimeout(() => {
        notification.classList.add('translate-y-4', 'opacity-0');
        setTimeout(() => notification.remove(), 300);
      }, 3000);
    });
  </script>
  @endpush
</div>
</x-portal.module-tabs>
