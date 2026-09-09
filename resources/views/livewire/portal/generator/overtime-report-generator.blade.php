<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <h3 class="mb-4 text-sm font-semibold text-ink-700">Form Laporan Lembur</h3>
    <form wire:submit="generate" class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Nomor Lembur (SPKL)</label>
        <input type="text" wire:model="spklNumber" placeholder="Contoh: 001/SPKL/1221/2026" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('spklNumber') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Tanggal Pelaksanaan</label>
        <input type="date" wire:model="date" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Nama Penandatangan</label>
        <select wire:model.live="employeeId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm">
          <option value="">Pilih Pegawai</option>
          @foreach($this->employees as $employee)
            <option value="{{ $employee->id }}">{{ $employee->name }}</option>
          @endforeach
        </select>
        @error('employeeId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">NIP</label>
        <input type="text" value="{{ $this->employeeNip }}" readonly class="w-full rounded-lg border border-border-200 bg-surface-100 px-3 py-2 text-sm text-ink-600" />
      </div>
      <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium text-ink-700">Tujuan Pelaksanaan</label>
        <textarea wire:model="purpose" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
        @error('purpose') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium text-ink-700">Hasil Pelaksanaan Lembur</label>
        <textarea wire:model="result" rows="4" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
        @error('result') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Tempat Tanda Tangan</label>
        <input type="text" wire:model="place" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('place') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Dokumentasi Pelaksanaan</label>
        <input type="file" wire:model="documentations" multiple accept="image/*" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        <p class="mt-1 text-xs text-ink-400">Opsional, dapat memilih beberapa gambar.</p>
        @error('documentations.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2 flex justify-end">
        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">
          Generate & Download DOCX
        </button>
      </div>
    </form>
  </div>
</div>
