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

      @if($this->canManage)
        <button type="button" wire:click="openCreateItem"
                class="inline-flex items-center gap-2 rounded-xl bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-bps-blue-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500 focus:ring-offset-2">
          <x-heroicon-o-cog-6-tooth class="h-4 w-4" />
          Kelola Item
        </button>
      @endif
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

  @if($showItemModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeItemModal">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative my-8 w-full max-w-2xl rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">{{ $editingItemId ? 'Ubah Item Monitoring' : 'Tambah Item Monitoring' }}</h2>
            <button type="button" wire:click="closeItemModal" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="saveItem" class="space-y-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Nama Item *</label>
              <input type="text" wire:model="formName" maxlength="150" placeholder="Contoh: SKP Bulanan" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('formName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Jenis Item *</label>
                <select wire:model.live="formType" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::TYPE_DOCUMENT }}">Dokumen</option>
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::TYPE_NUMERIC }}">Angka (akumulasi)</option>
                </select>
                @error('formType') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Periode *</label>
                <select wire:model="formPeriodType" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::PERIOD_MONTHLY }}">Bulanan</option>
                  <option value="{{ \App\Domain\Monitoring\Models\MonitoringItem::PERIOD_YEARLY }}">Tahunan</option>
                </select>
                @error('formPeriodType') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Target *</label>
                <input type="number" step="0.01" min="0.01" max="1000" wire:model="formTargetValue" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
                @error('formTargetValue') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Satuan</label>
                <input type="text" wire:model="formUnitLabel" maxlength="30" placeholder="Contoh: JP" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('formUnitLabel') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">
                Folder Sumber {{ $formType === \App\Domain\Monitoring\Models\MonitoringItem::TYPE_DOCUMENT ? '*' : '(opsional)' }}
              </label>
              <select wire:model="formSourceFolderId" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                <option value="">— Tanpa folder sumber —</option>
                @foreach($this->allFolders->groupBy('module_key') as $moduleKey => $folders)
                  <optgroup label="{{ ucfirst($moduleKey) }}">
                    @foreach($folders as $folder)
                      <option value="{{ $folder->id }}">{{ $folder->name }}</option>
                    @endforeach
                  </optgroup>
                @endforeach
              </select>
              <p class="mt-1 text-xs text-ink-500">Dokumen pada folder ini (termasuk subfolder) yang ditandai pegawai dan periode akan otomatis dihitung.</p>
              @error('formSourceFolderId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Ikon (Heroicon) *</label>
                <input type="text" wire:model="formIcon" maxlength="50" placeholder="o-clipboard-document-check" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
                @error('formIcon') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Warna Aksen *</label>
                <select wire:model="formAccent" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  <option value="bps-blue">Biru</option>
                  <option value="bps-green">Hijau</option>
                  <option value="bps-orange">Oranye</option>
                </select>
                @error('formAccent') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Deskripsi</label>
              <textarea wire:model="formDescription" rows="2" maxlength="500" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
              @error('formDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 items-end gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Urutan Tampil</label>
                <input type="number" wire:model="formSortOrder" min="0" max="9999" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('formSortOrder') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
                <input type="checkbox" wire:model="formIsActive" class="rounded border-border-300 text-bps-blue-600 focus:ring-bps-blue-500" />
                Aktif
              </label>
            </div>

            <div class="flex justify-end gap-2 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeItemModal" class="rounded-lg border border-border-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-50">Batal</button>
              <button type="submit" class="rounded-lg bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-bps-blue-700">Simpan</button>
            </div>
          </form>

          <div class="mt-6 border-t border-border-200 pt-4">
            <h3 class="text-sm font-semibold text-ink-900">Daftar Item</h3>
            @if($this->allItems->isEmpty())
              <p class="mt-2 text-xs text-ink-500">Belum ada item monitoring.</p>
            @else
              <ul class="mt-3 divide-y divide-border-200">
                @foreach($this->allItems as $item)
                  <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                    <div>
                      <p class="text-sm font-medium text-ink-900">
                        {{ $item->name }}
                        @unless($item->is_active)
                          <span class="ml-1 rounded-full bg-surface-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-500">Nonaktif</span>
                        @endunless
                      </p>
                      <p class="text-xs text-ink-500">
                        {{ $item->isDocument() ? 'Dokumen' : 'Angka' }} · {{ $item->period_type === 'monthly' ? 'Bulanan' : 'Tahunan' }} · Target {{ $item->formattedTarget() }}
                      </p>
                    </div>
                    <div class="flex items-center gap-1">
                      <button type="button" wire:click="openEditItem({{ $item->id }})" class="rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-bps-blue-700" title="Ubah">
                        <x-heroicon-o-pencil-square class="h-4 w-4" />
                      </button>
                      <button type="button" wire:click="toggleItem({{ $item->id }})" class="rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-bps-orange-700" title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                        <x-heroicon-o-eye-slash class="h-4 w-4" />
                      </button>
                      <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="Hapus item ini beserta seluruh data statusnya?" class="rounded-lg p-1.5 text-ink-500 hover:bg-danger/10 hover:text-danger" title="Hapus">
                        <x-heroicon-o-trash class="h-4 w-4" />
                      </button>
                    </div>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif
</div>
