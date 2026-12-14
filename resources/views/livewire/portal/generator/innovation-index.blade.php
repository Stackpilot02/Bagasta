<div class="space-y-6">
  <section class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm lg:p-6">
    <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
    <div class="flex flex-wrap items-start justify-between gap-4 pt-1">
      <div class="flex items-start gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-bps-blue-50 text-bps-blue-700">
          <x-heroicon-o-rocket-launch class="h-6 w-6" />
        </span>
        <div>
          <h1 class="text-lg font-bold text-ink-900">BAGASTA Generator</h1>
          <p class="mt-1 max-w-2xl text-sm text-ink-500">Katalog inovasi internal, eksternal, dan pusat. Pilih kartu untuk membuka layanan terkait.</p>
        </div>
      </div>

      @if($this->canManage)
        <button type="button" wire:click="openCreate" class="inline-flex items-center gap-2 rounded-xl bg-bps-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-bps-blue-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500 focus:ring-offset-2">
          <x-heroicon-o-plus class="h-4 w-4" />
          Tambah Inovasi
        </button>
      @endif
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-1.5 rounded-2xl border border-border-200 bg-surface-50 p-1.5" role="tablist" aria-label="Kategori inovasi">
      @foreach($this->categories as $key => $label)
        <button type="button"
                role="tab"
                aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                wire:click="selectTab('{{ $key }}')"
                class="rounded-xl px-4 py-2 text-sm transition-all focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40 {{ $activeTab === $key ? 'bg-white font-semibold text-bps-blue-700 shadow-sm ring-1 ring-bps-blue-500/20' : 'font-medium text-ink-600 hover:bg-white/70 hover:text-bps-blue-700' }}">
          {{ $label }}
        </button>
      @endforeach
    </div>
  </section>

  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @if($activeTab === 'internal')
      <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:border-bps-orange-300 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 z-10 h-1 bg-bps-orange-500"></div>
        <div class="relative aspect-[16/9] overflow-hidden bg-bps-blue-50">
          <img src="{{ asset('images/generator/generator-lembur.svg') }}"
               alt="Ilustrasi dokumen, kalender, dan jam lembur"
               class="h-full w-full object-cover"
               loading="lazy"
               width="800" height="450" />
          <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-bps-orange-700 ring-1 ring-bps-orange-500/20">Alat Internal</span>
        </div>
        <div class="flex flex-1 flex-col p-5 pt-4">
          <h3 class="text-sm font-semibold leading-snug text-ink-900">Generator Lembur</h3>
          <p class="mt-2 text-xs leading-relaxed text-ink-500">Buat laporan hasil lembur, surat perintah kerja lembur, surat tugas, dan daftar hadir dalam format DOCX.</p>
          <div class="mt-auto pt-4">
            <a href="{{ route('generator.overtime') }}" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-bps-orange-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-bps-orange-700 focus:outline-none focus:ring-2 focus:ring-bps-orange-500">
              Buka
              <x-heroicon-o-arrow-right class="h-4 w-4" />
            </a>
          </div>
        </div>
      </article>
    @endif

    @forelse($this->innovations as $innovation)
      @php
        $accent = \App\Domain\Innovation\Support\InnovationCatalog::accentClasses($innovation->accent);
        $icon = \App\Domain\Innovation\Support\InnovationCatalog::isValidIcon($innovation->icon) ? $innovation->icon : 'rocket-launch';
      @endphp
      <article wire:key="innovation-{{ $innovation->id }}" class="group relative flex flex-col overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:border-bps-blue-300 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 z-10 h-1 {{ $accent['bar'] }}"></div>
        <div class="relative flex aspect-[16/9] items-center justify-center overflow-hidden bg-gradient-to-br {{ $accent['band'] }}">
          <span class="absolute h-28 w-28 rounded-full bg-current opacity-[0.07]"></span>
          <span class="absolute -bottom-10 -left-10 h-24 w-24 rounded-full bg-current opacity-[0.05]"></span>
          <x-dynamic-component :component="'heroicon-o-'.$icon" class="relative h-14 w-14" />
        </div>
        <div class="flex flex-1 flex-col p-5 pt-4">
          <div class="flex items-start justify-between gap-3">
            <h3 class="line-clamp-2 text-sm font-semibold leading-snug text-ink-900">{{ $innovation->title }}</h3>
            @unless($innovation->is_active)
              <span class="shrink-0 rounded-full bg-ink-100 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-500">Nonaktif</span>
            @endunless
          </div>
          @if($innovation->description)
            <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-ink-500">{{ $innovation->description }}</p>
          @endif
          @if($this->canManage)
            <div class="innovation-admin-toolbar mt-3 flex items-center justify-end gap-1 border-t border-border-200 pt-2">
              <button type="button" wire:click="toggleActive({{ $innovation->id }})" class="rounded-md px-2 py-1 text-[11px] font-medium text-ink-500 transition-colors hover:bg-surface-100 hover:text-ink-800" title="{{ $innovation->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                <x-heroicon-o-eye-slash class="mr-1 inline-block h-3.5 w-3.5" />
                {{ $innovation->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
              </button>
              <button type="button" wire:click="openEdit({{ $innovation->id }})" class="rounded-md px-2 py-1 text-[11px] font-medium text-bps-blue-600 transition-colors hover:bg-bps-blue-50 hover:text-bps-blue-800" title="Edit">
                <x-heroicon-o-pencil-square class="mr-1 inline-block h-3.5 w-3.5" />
                Edit
              </button>
              <button type="button" wire:click="deleteInnovation({{ $innovation->id }})" wire:confirm="Hapus kartu inovasi ini?" class="rounded-md px-2 py-1 text-[11px] font-medium text-red-600 transition-colors hover:bg-red-50 hover:text-red-700" title="Hapus">
                <x-heroicon-o-trash class="mr-1 inline-block h-3.5 w-3.5" />
                Hapus
              </button>
            </div>
          @endif
          <div class="mt-auto pt-4">
            <a href="{{ $innovation->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-primary-700 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500">
              Buka Inovasi
              <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
            </a>
          </div>
        </div>
      </article>
    @empty
      @if($activeTab !== 'internal')
        <div class="col-span-full rounded-2xl border border-dashed border-border-200 bg-surface-100/50 p-10 text-center">
          <x-heroicon-o-light-bulb class="mx-auto h-10 w-10 text-ink-300" />
          <p class="mt-3 text-sm font-medium text-ink-700">Belum ada kartu inovasi pada tab ini</p>
          <p class="mt-1 text-xs text-ink-500">Kartu yang ditambahkan pengelola akan tampil di sini.</p>
        </div>
      @endif
    @endforelse
  </div>

  @if($showFormModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
      <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-center justify-between border-b border-border-200 pb-4">
            <h2 class="text-lg font-semibold text-ink-900">{{ $editingId ? 'Ubah Kartu Inovasi' : 'Tambah Kartu Inovasi' }}</h2>
            <button type="button" wire:click="closeForm" class="rounded-lg p-1.5 text-ink-400 hover:bg-surface-100 hover:text-ink-800" aria-label="Tutup">
              <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
          </div>

          <form wire:submit="saveInnovation" class="space-y-4">
            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Kategori *</label>
              <select wire:model="formCategory" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required>
                @foreach($this->categories as $value => $label)
                  <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
              </select>
              @error('formCategory') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Judul *</label>
              <input type="text" wire:model="formTitle" maxlength="150" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('formTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">Deskripsi Singkat</label>
              <textarea wire:model="formDescription" rows="3" maxlength="500" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm"></textarea>
              @error('formDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-ink-500">URL Tujuan *</label>
              <input type="url" wire:model="formUrl" placeholder="https://..." maxlength="500" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
              @error('formUrl') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Ikon *</label>
                <select wire:model="formIcon" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  @foreach($this->icons as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                  @endforeach
                </select>
                @error('formIcon') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Warna Aksen *</label>
                <select wire:model="formAccent" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm">
                  @foreach($this->accents as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                  @endforeach
                </select>
                @error('formAccent') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
            </div>

            <div class="grid grid-cols-2 items-end gap-4">
              <div>
                <label class="mb-1 block text-xs font-medium text-ink-500">Urutan Tampil</label>
                <input type="number" wire:model="formSortOrder" min="0" max="9999" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
                @error('formSortOrder') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
              </div>
              <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
                <input type="checkbox" wire:model="formIsActive" class="rounded border-border-200 text-bps-blue-600 focus:ring-bps-blue-500" />
                Aktif
              </label>
            </div>

            <div class="flex justify-end gap-3 border-t border-border-200 pt-4">
              <button type="button" wire:click="closeForm" class="rounded-lg border border-border-200 bg-white px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-100">Batal</button>
              <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-lg bg-bps-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-bps-blue-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="saveInnovation">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Kartu' }}</span>
                <span wire:loading wire:target="saveInnovation">Menyimpan...</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
