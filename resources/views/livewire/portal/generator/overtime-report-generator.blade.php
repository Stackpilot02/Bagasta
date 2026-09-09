<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <h3 class="mb-4 text-sm font-semibold text-ink-700">Form Laporan Lembur</h3>
    <form wire:submit="generate" class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Nama Pegawai</label>
        <input type="text" wire:model="employeeName" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('employeeName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Tanggal Lembur</label>
        <input type="date" wire:model="date" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Jam Mulai (HH:mm)</label>
        <input type="text" wire:model="startTime" placeholder="17:00" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('startTime') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Jam Selesai (HH:mm)</label>
        <input type="text" wire:model="endTime" placeholder="20:00" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('endTime') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium text-ink-700">Nama Kegiatan</label>
        <input type="text" wire:model="activity" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('activity') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium text-ink-700">Uraian Pekerjaan Lembur</label>
        <textarea wire:model="description" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
        @error('description') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2 flex justify-end">
        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">
          Generate & Download DOCX
        </button>
      </div>
    </form>
  </div>
</div>
