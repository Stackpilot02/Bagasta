<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-ink-400">Kalender Kantor</p>
        <h2 class="mt-1 text-xl font-bold tracking-tight text-ink-900">{{ $firstDayOfMonth->translatedFormat('F Y') }}</h2>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" wire:click="prevMonth" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border-200 bg-white text-ink-600 transition-colors hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-primary-500" aria-label="Bulan sebelumnya">
          <x-heroicon-o-chevron-left class="h-4 w-4" />
        </button>
        <button type="button" wire:click="goToToday" class="inline-flex h-9 items-center rounded-lg border border-border-200 bg-white px-3 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-primary-500">
          Hari Ini
        </button>
        <button type="button" wire:click="nextMonth" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border-200 bg-white text-ink-600 transition-colors hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-primary-500" aria-label="Bulan berikutnya">
          <x-heroicon-o-chevron-right class="h-4 w-4" />
        </button>
        @can('agenda.manage')
          <button type="button" wire:click="openCreate('{{ $selectedDate }}')" class="inline-flex h-9 items-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
            <x-heroicon-o-plus class="h-4 w-4" /> Tambah Agenda
          </button>
        @endcan
      </div>
    </div>

    <div class="mt-5 grid grid-cols-7 border-y border-border-200 text-center text-xs font-semibold uppercase tracking-wider text-ink-400">
      @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $i => $dayName)
        <div class="py-3 {{ $i >= 5 ? 'text-rose-500 font-bold bg-rose-50/40' : '' }}">{{ $dayName }}</div>
      @endforeach
    </div>

    <div class="grid grid-cols-7 divide-x divide-y divide-border-200 border-b border-border-200 text-sm">
      @foreach($calendarDays as $index => $day)
        @php
          $isWeekend = ($index % 7) >= 5;
        @endphp
        <button
          type="button"
          wire:click="selectDate('{{ $day['date'] }}')"
          class="group relative min-h-28 p-2 text-left transition-all duration-150 focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary-500
            {{ ! $day['isCurrentMonth'] ? 'bg-surface-100/40 text-ink-400 opacity-60' : ($isWeekend ? 'bg-rose-50/20 text-ink-800' : 'bg-white text-ink-800') }}
            {{ $day['hasEvents'] && $day['isCurrentMonth'] ? 'hover:bg-primary-50/30' : 'hover:bg-surface-100' }}
            {{ $day['isSelected'] ? '!bg-primary-50/80 ring-2 ring-inset ring-primary-600 shadow-sm' : '' }}"
        >
          <div class="flex items-center justify-between">
            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs font-semibold
              {{ $day['isToday'] ? 'bg-primary-700 text-white shadow-sm ring-2 ring-primary-300' : ($day['isSelected'] ? 'font-bold text-primary-900' : '') }}
              {{ $isWeekend && ! $day['isToday'] && $day['isCurrentMonth'] ? 'text-rose-600' : '' }}">
              {{ $day['dayNumber'] }}
            </span>

            @if($day['hasEvents'])
              <div class="flex items-center gap-1">
                @foreach($day['categoryDots'] as $cat)
                  <span class="inline-block h-2 w-2 rounded-full {{ $categoryMeta[$cat]['dot'] ?? 'bg-primary-500' }} ring-1 ring-white" title="{{ $categoryMeta[$cat]['label'] ?? $cat }}"></span>
                @endforeach
                @if($day['eventCount'] > 1)
                  <span class="ml-0.5 rounded bg-primary-100 px-1 py-0.2 text-[10px] font-bold text-primary-800 tabular-nums">
                    {{ $day['eventCount'] }}
                  </span>
                @endif
              </div>
            @endif
          </div>

          <div class="mt-2 space-y-1">
            @foreach($day['events']->take(2) as $event)
              <div class="truncate rounded-md px-1.5 py-0.5 text-[11px] font-medium shadow-2xs border border-black/5 {{ match($event->category) {
                'rapat' => 'bg-primary-100 text-primary-800 border-primary-200',
                'pelatihan' => 'bg-violet-100 text-violet-800 border-violet-200',
                'deadline' => 'bg-rose-100 text-rose-800 border-rose-200',
                'pendataan' => 'bg-teal-100 text-teal-800 border-teal-200',
                'perjalanan_dinas' => 'bg-amber-100 text-amber-800 border-amber-200',
                'kegiatan_pimpinan' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                default => 'bg-surface-100 text-ink-700 border-border-200'
              } }}">
                <span class="font-mono text-[10px] font-bold opacity-80">{{ $event->starts_at->format('H:i') }}</span>
                <span>{{ $event->title }}</span>
              </div>
            @endforeach
            @if($day['events']->count() > 2)
              <div class="px-1 text-[10px] font-semibold text-primary-700">+{{ $day['events']->count() - 2 }} agenda lainnya</div>
            @endif
          </div>
        </button>
      @endforeach
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border-200 pt-3 text-xs text-ink-500">
      <span class="font-semibold text-ink-700">Kategori:</span>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary-500"></span> Rapat</div>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span> Pelatihan</div>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-teal-500"></span> Pendataan</div>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Perjalanan Dinas</div>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Deadline</div>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span> Pimpinan</div>
      <div class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-ink-400"></span> Umum</div>
    </div>
  </div>

  <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
    <section class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="text-xs font-semibold uppercase tracking-widest text-ink-400">Tanggal Dipilih</p>
          <h3 class="mt-1 text-lg font-semibold tracking-tight text-ink-900">{{ $selectedDateCarbon?->translatedFormat('l, j F Y') }}</h3>
        </div>
        @can('agenda.manage')
          <button type="button" wire:click="openCreate('{{ $selectedDate }}')" class="inline-flex items-center gap-2 rounded-lg border border-border-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-primary-500">
            <x-heroicon-o-plus class="h-4 w-4" /> Agenda tanggal ini
          </button>
        @endcan
      </div>

      <div class="mt-5 space-y-3">
        @forelse($selectedDateEvents as $event)
          <article class="rounded-xl border border-border-200 bg-surface-100 p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ match($event->category) { 'rapat' => 'bg-primary-50 text-primary-700', 'pelatihan' => 'bg-indigo-50 text-indigo-700', 'deadline' => 'bg-rose-50 text-rose-700', 'pendataan' => 'bg-teal-50 text-teal-700', 'perjalanan_dinas' => 'bg-amber-50 text-amber-700', default => 'bg-white text-ink-600' } }}">{{ str_replace('_', ' ', $event->category) }}</span>
                  <p class="font-mono text-xs tabular-nums text-ink-500">{{ $event->starts_at->format('H:i') }}{{ $event->ends_at ? ' - '.$event->ends_at->format('H:i') : '' }}</p>
                </div>
                <h4 class="mt-2 text-sm font-semibold text-ink-900">{{ $event->title }}</h4>
                <p class="mt-1 text-xs text-ink-500">{{ $event->location ?: 'Lokasi belum ditentukan' }}</p>
                @if($event->description)
                  <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $event->description }}</p>
                @endif
              </div>
              @can('agenda.manage')
                <div class="flex gap-1">
                  <button type="button" wire:click="openEdit({{ $event->id }})" class="rounded-lg p-1.5 text-ink-500 hover:bg-white hover:text-ink-800" aria-label="Edit agenda">
                    <x-heroicon-o-pencil-square class="h-4 w-4" />
                  </button>
                  <button type="button" wire:click="delete({{ $event->id }})" onclick="return confirm('Hapus agenda ini?')" class="rounded-lg p-1.5 text-danger hover:bg-white" aria-label="Hapus agenda">
                    <x-heroicon-o-trash class="h-4 w-4" />
                  </button>
                </div>
              @endcan
            </div>
          </article>
        @empty
          <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border-200 bg-surface-100/50 px-4 py-10 text-center">
            <x-heroicon-o-calendar-days class="h-10 w-10 text-ink-300" />
            <p class="mt-3 text-sm font-medium text-ink-700">Belum ada agenda pada tanggal ini.</p>
            <p class="mt-1 text-xs text-ink-500">Pilih tanggal lain atau tambahkan agenda baru.</p>
          </div>
        @endforelse
      </div>
    </section>

    <aside class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm lg:p-6">
      <h3 class="text-sm font-semibold text-ink-700">Agenda Mendatang</h3>
      <div class="mt-4 space-y-3">
        @forelse($upcomingEvents as $event)
          <button type="button" wire:click="selectDate('{{ $event->starts_at->format('Y-m-d') }}')" class="w-full rounded-xl border border-border-200 bg-white p-3 text-left transition-colors hover:bg-surface-100 focus:outline-none focus:ring-2 focus:ring-primary-500">
            <p class="font-mono text-xs tabular-nums text-ink-500">{{ $event->starts_at->translatedFormat('d M Y, H:i') }}</p>
            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $event->title }}</p>
            <p class="mt-1 truncate text-xs text-ink-500">{{ $event->location ?: 'Lokasi belum ditentukan' }}</p>
          </button>
        @empty
          <div class="rounded-xl border border-dashed border-border-200 bg-surface-100/50 p-5 text-center text-sm text-ink-500">Tidak ada agenda mendatang.</div>
        @endforelse
      </div>
    </aside>
  </div>

  @if($showForm)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-5 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">{{ $editingId ? 'Edit Agenda' : 'Tambah Agenda' }}</h2>
            <button type="button" wire:click="closeForm" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup form">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="save" class="space-y-4">
            <div>
              <label class="mb-1 block text-sm font-medium text-ink-700">Judul *</label>
              <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required />
              @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-sm font-medium text-ink-700">Kategori *</label>
                <select wire:model="category" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  <option value="rapat">Rapat</option>
                  <option value="pelatihan">Pelatihan</option>
                  <option value="pendataan">Pendataan</option>
                  <option value="perjalanan_dinas">Perjalanan dinas</option>
                  <option value="deadline">Deadline</option>
                  <option value="kegiatan_pimpinan">Kegiatan pimpinan</option>
                  <option value="umum">Umum</option>
                </select>
              </div>
              <div>
                <label class="mb-1 block text-sm font-medium text-ink-700">Lokasi</label>
                <input type="text" wire:model="location" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
              </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-sm font-medium text-ink-700">Mulai *</label>
                <input type="datetime-local" wire:model="startsAt" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required />
                @error('startsAt') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-sm font-medium text-ink-700">Selesai</label>
                <input type="datetime-local" wire:model="endsAt" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
                @error('endsAt') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium text-ink-700">Deskripsi</label>
              <textarea wire:model="description" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"></textarea>
            </div>

            <div class="flex justify-end gap-3 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeForm" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
              <button type="submit" class="rounded-lg bg-primary-700 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-800">Simpan Agenda</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
