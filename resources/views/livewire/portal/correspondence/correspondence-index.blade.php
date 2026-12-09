<x-portal.module-tabs module-key="persuratan" main-label="Arsip Surat">
<div class="space-y-6">
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <button type="button" wire:click="setTab('incoming')" class="group overflow-hidden rounded-2xl bg-sky-600 text-left text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex items-start justify-between p-5">
        <div>
          <p class="text-sm font-semibold text-white/90">Surat Masuk</p>
          <p class="mt-1 font-mono text-3xl font-bold tabular-nums">{{ $counts['incoming'] }}</p>
        </div>
        <x-heroicon-o-envelope-open class="h-9 w-9 text-white/70" />
      </div>
      <div class="flex items-center justify-between bg-black/10 px-5 py-2 text-xs font-semibold">
        <span>Lihat Detail</span>
        <span>&rarr;</span>
      </div>
    </button>

    <button type="button" wire:click="setTab('outgoing')" class="group overflow-hidden rounded-2xl bg-emerald-600 text-left text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex items-start justify-between p-5">
        <div>
          <p class="text-sm font-semibold text-white/90">Surat Keluar</p>
          <p class="mt-1 font-mono text-3xl font-bold tabular-nums">{{ $counts['outgoing'] }}</p>
        </div>
        <x-heroicon-o-paper-airplane class="h-9 w-9 text-white/70" />
      </div>
      <div class="flex items-center justify-between bg-black/10 px-5 py-2 text-xs font-semibold">
        <span>Lihat Detail</span>
        <span>&rarr;</span>
      </div>
    </button>

    <button type="button" wire:click="setTab('sk')" class="group overflow-hidden rounded-2xl bg-amber-600 text-left text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex items-start justify-between p-5">
        <div>
          <p class="text-sm font-semibold text-white/90">Surat SK</p>
          <p class="mt-1 font-mono text-3xl font-bold tabular-nums">{{ $counts['sk'] }}</p>
        </div>
        <x-heroicon-o-document-text class="h-9 w-9 text-white/70" />
      </div>
      <div class="flex items-center justify-between bg-black/10 px-5 py-2 text-xs font-semibold">
        <span>Lihat Detail</span>
        <span>&rarr;</span>
      </div>
    </button>

    <button type="button" wire:click="setTab('bast')" class="group overflow-hidden rounded-2xl bg-rose-600 text-left text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex items-start justify-between p-5">
        <div>
          <p class="text-sm font-semibold text-white/90">Surat BAST</p>
          <p class="mt-1 font-mono text-3xl font-bold tabular-nums">{{ $counts['bast'] }}</p>
        </div>
        <x-heroicon-o-clipboard-document-check class="h-9 w-9 text-white/70" />
      </div>
      <div class="flex items-center justify-between bg-black/10 px-5 py-2 text-xs font-semibold">
        <span>Lihat Detail</span>
        <span>&rarr;</span>
      </div>
    </button>

    <button type="button" wire:click="setTab('spd')" class="group overflow-hidden rounded-2xl bg-purple-600 text-left text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex items-start justify-between p-5">
        <div>
          <p class="text-sm font-semibold text-white/90">Surat SPD</p>
          <p class="mt-1 font-mono text-3xl font-bold tabular-nums">{{ $counts['spd'] }}</p>
        </div>
        <x-heroicon-o-document-duplicate class="h-9 w-9 text-white/70" />
      </div>
      <div class="flex items-center justify-between bg-black/10 px-5 py-2 text-xs font-semibold">
        <span>Lihat Detail</span>
        <span>&rarr;</span>
      </div>
    </button>

    <button type="button" wire:click="setTab('duty')" class="group overflow-hidden rounded-2xl bg-indigo-600 text-left text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex items-start justify-between p-5">
        <div>
          <p class="text-sm font-semibold text-white/90">Surat Tugas</p>
          <p class="mt-1 font-mono text-3xl font-bold tabular-nums">{{ $counts['duty'] }}</p>
        </div>
        <x-heroicon-o-briefcase class="h-9 w-9 text-white/70" />
      </div>
      <div class="flex items-center justify-between bg-black/10 px-5 py-2 text-xs font-semibold">
        <span>Lihat Detail</span>
        <span>&rarr;</span>
      </div>
    </button>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white p-4 shadow-sm">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" wire:click="setTab('dashboard')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'dashboard' ? 'bg-primary-700 text-white shadow-sm ring-2 ring-primary-300' : 'bg-surface-100 text-ink-600 hover:bg-surface-200 hover:text-ink-800' }}">
          <x-heroicon-o-home class="h-4 w-4" /> Menu Utama
        </button>

        <span class="hidden h-6 w-px bg-border-200 sm:inline-block"></span>

        <button type="button" wire:click="setTab('incoming')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'incoming' ? 'bg-sky-600 text-white shadow-sm ring-2 ring-sky-300' : 'bg-sky-50 text-sky-700 hover:bg-sky-100' }}">
          <x-heroicon-o-envelope-open class="h-4 w-4" /> Surat Masuk
        </button>
        <button type="button" wire:click="setTab('outgoing')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'outgoing' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-300' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
          <x-heroicon-o-paper-airplane class="h-4 w-4" /> Surat Keluar
        </button>
        <button type="button" wire:click="setTab('sk')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'sk' ? 'bg-amber-600 text-white shadow-sm ring-2 ring-amber-300' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
          <x-heroicon-o-document-text class="h-4 w-4" /> Surat SK
        </button>
        <button type="button" wire:click="setTab('bast')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'bast' ? 'bg-rose-600 text-white shadow-sm ring-2 ring-rose-300' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
          <x-heroicon-o-clipboard-document-check class="h-4 w-4" /> Surat BAST
        </button>
        <button type="button" wire:click="setTab('spd')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'spd' ? 'bg-violet-600 text-white shadow-sm ring-2 ring-violet-300' : 'bg-violet-50 text-violet-700 hover:bg-violet-100' }}">
          <x-heroicon-o-document-duplicate class="h-4 w-4" /> Surat SPD
        </button>
        <button type="button" wire:click="setTab('duty')" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-all {{ $activeTab === 'duty' ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-300' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }}">
          <x-heroicon-o-briefcase class="h-4 w-4" /> Surat Tugas
        </button>
      </div>

      @can('persuratan.manage')
        <div class="flex justify-end">
          <button type="button" wire:click="openCreate" class="inline-flex shrink-0 whitespace-nowrap items-center gap-2 rounded-xl bg-primary-700 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
            <x-heroicon-o-plus class="h-5 w-5 shrink-0" />
            <span>Tambah Surat</span>
          </button>
        </div>
      @endcan
    </div>
  </div>

  @if($activeTab === 'dashboard')
    <div class="grid gap-6 xl:grid-cols-2">
      <section class="overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-border-200 px-5 py-3.5">
          <h3 class="font-semibold text-ink-900">Surat Masuk Terbaru</h3>
          <button type="button" wire:click="setTab('incoming')" class="text-xs font-semibold text-primary-700 hover:underline">Lihat Semua &rarr;</button>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-left text-sm">
            <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
              <tr>
                <th class="px-4 py-3">No. Surat</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Pengirim</th>
                <th class="px-4 py-3">Perihal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-200">
              @forelse($latestIncoming as $row)
                <tr class="hover:bg-surface-100 transition-colors">
                  <td class="px-4 py-3 font-mono text-xs font-medium text-ink-800">{{ $row->letter_number }}</td>
                  <td class="px-4 py-3 font-mono text-xs text-ink-600">{{ $row->letter_date->format('d-m-Y') }}</td>
                  <td class="px-4 py-3 text-ink-700">{{ $row->sender }}</td>
                  <td class="px-4 py-3 text-ink-900"><div class="line-clamp-2 max-w-xs">{{ $row->subject }}</div></td>
                </tr>
              @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-ink-400">Belum ada surat masuk.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-border-200 px-5 py-3.5">
          <h3 class="font-semibold text-ink-900">Surat Keluar Terbaru</h3>
          <button type="button" wire:click="setTab('outgoing')" class="text-xs font-semibold text-primary-700 hover:underline">Lihat Semua &rarr;</button>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-left text-sm">
            <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
              <tr>
                <th class="px-4 py-3">No. Surat</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Tujuan</th>
                <th class="px-4 py-3">Perihal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-200">
              @forelse($latestOutgoing as $row)
                <tr class="hover:bg-surface-100 transition-colors">
                  <td class="px-4 py-3 font-mono text-xs font-medium text-ink-800">{{ $row->letter_number }}</td>
                  <td class="px-4 py-3 font-mono text-xs text-ink-600">{{ $row->letter_date->format('d-m-Y') }}</td>
                  <td class="px-4 py-3 text-ink-700">{{ $row->recipient }}</td>
                  <td class="px-4 py-3 text-ink-900"><div class="line-clamp-2 max-w-xs">{{ $row->subject }}</div></td>
                </tr>
              @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-ink-400">Belum ada surat keluar.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  @else
    @php
      $rows = match($activeTab) {
        'incoming' => $incomingLetters,
        'outgoing' => $outgoingLetters,
        'sk' => $skLetters,
        'bast' => $bastLetters,
        'spd' => $spdLetters,
        'duty' => $dutyLetters,
        default => collect()
      };
    @endphp

    <div class="rounded-2xl border border-border-200 bg-white p-4 shadow-sm">
      <div class="relative flex-1">
        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
        <input
          type="search"
          wire:model.live.debounce.300ms="search"
          class="w-full rounded-xl border border-border-200 bg-surface-100/50 py-2.5 pl-10 pr-4 text-sm text-ink-800 placeholder:text-ink-400 focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"
          placeholder="Cari berdasarkan nomor, perihal, nama pegawai, atau tujuan..."
        />
      </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
      <div class="flex items-center gap-2 border-b border-border-200 bg-surface-100/50 px-6 py-3">
        <span class="rounded bg-emerald-600 px-2 py-1 text-xs font-bold text-white shadow-2xs">Excel</span>
        <span class="rounded bg-sky-600 px-2 py-1 text-xs font-bold text-white shadow-2xs">Word</span>
        <span class="rounded bg-rose-600 px-2 py-1 text-xs font-bold text-white shadow-2xs">PDF</span>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border-200 text-left text-sm">
          <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
            <tr>
              <th class="w-12 px-4 py-3.5 text-center">No</th>
              <th class="cursor-pointer px-6 py-3.5 hover:bg-surface-200" wire:click="sort('letter_number')">
                <div class="flex items-center gap-1">
                  <span>Nomor Surat</span>
                  @if($sortBy === 'letter_number')
                    <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                  @endif
                </div>
              </th>
              <th class="cursor-pointer px-6 py-3.5 hover:bg-surface-200" wire:click="sort('letter_date')">
                <div class="flex items-center gap-1">
                  <span>Tanggal</span>
                  @if($sortBy === 'letter_date')
                    <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                  @endif
                </div>
              </th>
              <th class="px-6 py-3.5">
                {{ match($activeTab) {
                  'incoming' => 'Pengirim',
                  'outgoing' => 'Tujuan',
                  'sk' => 'Penerima',
                  'bast' => 'Jenis BAST',
                  'spd' => 'Nama Pegawai',
                  'duty' => 'Nama Pegawai',
                  default => 'Keterangan'
                } }}
              </th>
              <th class="px-6 py-3.5">Perihal</th>
              @if($activeTab === 'spd')
                <th class="px-6 py-3.5">Tanggal Berangkat</th>
              @endif
              <th class="px-6 py-3.5 text-center">File</th>
              <th class="px-6 py-3.5 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-200 bg-white">
            @forelse($rows as $idx => $row)
              <tr class="hover:bg-surface-100 transition-colors">
                <td class="px-4 py-4 text-center font-mono text-xs text-ink-500">
                  {{ (method_exists($rows, 'firstItem') && $rows->firstItem() ? $rows->firstItem() + $idx : $idx + 1) }}
                </td>
                <td class="px-6 py-4 font-mono text-xs font-semibold text-ink-900">{{ $row->letter_number }}</td>
                <td class="px-6 py-4 font-mono text-xs text-ink-600">
                  {{ $row->letter_date->format('d-m-Y') }}
                </td>
                <td class="px-6 py-4 text-ink-700">
                  {{ $row->sender ?? $row->recipient ?? $row->bast_type ?? $row->employee_name ?? '-' }}
                </td>
                <td class="px-6 py-4 text-ink-900">
                  <div class="line-clamp-2 max-w-md">{{ $row->subject }}</div>
                </td>
                @if($activeTab === 'spd')
                  <td class="px-6 py-4 font-mono text-xs text-ink-600">
                    {{ $row->departure_date ? $row->departure_date->format('d-m-Y') : '-' }}
                  </td>
                @endif
                <td class="px-6 py-4 text-center">
                  @if($row->file)
                    <x-portal.file-actions :file="$row->file" />
                  @else
                    <span class="rounded bg-surface-100 px-2 py-0.5 text-xs text-ink-400">Tidak ada</span>
                  @endif
                </td>
                <td class="px-6 py-4 text-center">
                  <div class="flex items-center justify-center gap-1.5">
                    @can('persuratan.manage')
                      <button type="button" wire:click="openEdit({{ $row->id }})" class="rounded bg-amber-500 p-1.5 text-white shadow-2xs hover:bg-amber-600 transition-colors" title="Edit">
                        <x-heroicon-o-pencil-square class="h-4 w-4" />
                      </button>
                      <button type="button" wire:click="delete({{ $row->id }})" onclick="return confirm('Hapus surat ini?')" class="rounded bg-rose-600 p-1.5 text-white shadow-2xs hover:bg-rose-700 transition-colors" title="Hapus">
                        <x-heroicon-o-trash class="h-4 w-4" />
                      </button>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ $activeTab === 'spd' ? 8 : 7 }}" class="px-6 py-12 text-center text-sm text-ink-400">
                  Belum ada data surat pada kategori ini.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if(method_exists($rows, 'links'))
        <div class="border-t border-border-200 px-6 py-3">
          {{ $rows->links() }}
        </div>
      @endif
    </div>
  @endif

  @if($showForm)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-5 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">
              {{ $editingId ? 'Edit' : 'Tambah' }}
              {{ match($activeTab) {
                'incoming' => 'Surat Masuk',
                'outgoing' => 'Surat Keluar',
                'sk' => 'Surat SK',
                'bast' => 'Surat BAST',
                'spd' => 'Surat SPD',
                'duty' => 'Surat Tugas',
                default => 'Surat'
              } }}
            </h2>
            <button type="button" wire:click="closeForm" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="save" class="space-y-4">
            @if(in_array($activeTab, ['outgoing','sk','spd','duty']) && ! $editingId)
              <label class="flex items-center gap-2 text-sm font-medium text-ink-700">
                <input type="checkbox" wire:model.live="autoGenerateNumber" class="rounded border-border-300 text-primary-600 focus:ring-primary-500">
                Generate nomor surat otomatis
              </label>
            @endif

            @if($activeTab === 'outgoing')
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Kode Referensi *</label>
                <input type="text" wire:model.live="referenceCode" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Contoh: KU.320, OT.01, PR.100">
              </div>
            @endif

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Nomor Surat *</label>
              <input type="text" wire:model="letterNumber" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 {{ $autoGenerateNumber && in_array($activeTab, ['outgoing','sk','spd','duty']) && ! $editingId ? 'bg-surface-100 text-ink-600' : 'bg-white' }}" @if($autoGenerateNumber && in_array($activeTab, ['outgoing','sk','spd','duty']) && ! $editingId) readonly @endif required>
              @error('letterNumber')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Surat *</label>
                <input type="date" wire:model.live="letterDate" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required>
                @error('letterDate')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
              </div>
              @if($activeTab === 'incoming')
                <div>
                  <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Terima *</label>
                  <input type="date" wire:model="receivedDate" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required>
                  @error('receivedDate')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
              @endif
            </div>

            @if($activeTab === 'bast')
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Jenis BAST *</label>
                <select wire:model="bastType" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" required>
                  <option value="BAST Pengadaan Barang">BAST Pengadaan Barang</option>
                  <option value="BAST Pengadaan Jasa">BAST Pengadaan Jasa</option>
                  <option value="BAST Honor / Mitra">BAST Honor / Mitra</option>
                  <option value="BAST Kegiatan Lapangan">BAST Kegiatan Lapangan</option>
                  <option value="BAST Lainnya">BAST Lainnya</option>
                </select>
                @error('bastType')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
              </div>
            @else
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">
                  {{ match($activeTab) {
                    'incoming' => 'Pengirim *',
                    'outgoing' => 'Tujuan *',
                    'sk' => 'Penerima SK',
                    'spd' => 'Ditujukan Pada *',
                    'duty' => 'Nama Pegawai / Petugas *',
                    default => 'Pihak Terkait *'
                  } }}
                </label>
                <input type="text" wire:model="party" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Ketik nama atau instansi" @if($activeTab !== 'sk') required @endif>
                @error('party')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
              </div>
            @endif

            @if($activeTab === 'spd')
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Berangkat</label>
                  <input type="date" wire:model="departureDate" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  @error('departureDate')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                  <label class="mb-1 block text-xs font-medium text-ink-500">Tanggal Kembali</label>
                  <input type="date" wire:model="returnDate" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  @error('returnDate')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
              </div>
            @endif

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Perihal *</label>
              <textarea wire:model="subject" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Ketik rincian perihal surat" required></textarea>
              @error('subject')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Tautan Dokumen (Opsional)</label>
              <input type="url" wire:model="externalUrl" placeholder="https://..." class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
              @error('externalUrl')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">File Surat (Opsional)</label>
              <input type="file" wire:model="fileUpload" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
              <p class="mt-1 text-[11px] text-ink-400">Format yang diizinkan: PDF, DOC, DOCX, JPG, JPEG, PNG (Maks 20MB)</p>
              @error('fileUpload')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="flex justify-end gap-3 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeForm" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
              <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-800 disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Simpan Surat</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
</x-portal.module-tabs>
