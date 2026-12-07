<div>
  <div class="relative overflow-hidden rounded-2xl border border-bps-orange-500/20 bg-white p-5 shadow-sm lg:p-6">
    <div class="bps-tricolor-bar absolute inset-x-0 top-0 h-1"></div>
    <div class="mb-5 flex items-center gap-3 border-b border-border-200 pb-4">
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-bps-orange-100 text-bps-orange-600">
        <x-heroicon-o-document-duplicate class="h-5 w-5" />
      </span>
      <div>
        <h3 class="text-sm font-bold text-ink-900">Form BAGASTA Generator</h3>
        <p class="text-xs text-ink-500">Pembuatan dokumen otomatis berbasis template resmi kantor.</p>
      </div>
    </div>

    @php($typeLabels = [
      'laporan_lembur' => ['label' => 'Nomor Laporan / SPKL', 'purpose' => 'Tujuan Pelaksanaan', 'result' => true],
      'surat_perintah_lembur' => ['label' => 'Nomor SPKL', 'purpose' => 'Tujuan Pelaksanaan', 'result' => false],
      'surat_tugas' => ['label' => 'Nomor Surat Tugas', 'purpose' => 'Uraian Tugas', 'result' => false],
      'daftar_hadir_lembur' => ['label' => 'Nomor Daftar Hadir', 'purpose' => null, 'result' => false],
    ][$documentType] ?? ['label' => 'Nomor Dokumen', 'purpose' => 'Uraian', 'result' => false])

    <form wire:submit="generate" class="grid gap-4 sm:grid-cols-2">
      <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium text-ink-700">Jenis Dokumen</label>
        <select wire:model.live="documentType" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm">
          @foreach($this->documentTypes as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
        @error('documentType') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">{{ $typeLabels['label'] }}</label>
        <input type="text" wire:model="spklNumber" placeholder="Contoh: 001/SPKL/1221/2026" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('spklNumber') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Tanggal Pelaksanaan</label>
        <input type="date" wire:model="date" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>

      @if(in_array($documentType, ['surat_perintah_lembur', 'daftar_hadir_lembur'], true))
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Jam Mulai</label>
          <input type="time" wire:model="startTime" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          @error('startTime') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Jam Selesai</label>
          <input type="time" wire:model="endTime" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          @error('endTime') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
      @endif

      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Nama Pegawai</label>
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

      @if($typeLabels['purpose'])
        <div class="sm:col-span-2">
          <label class="mb-1 block text-sm font-medium text-ink-700">{{ $typeLabels['purpose'] }}</label>
          <textarea wire:model="purpose" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
          @error('purpose') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
      @endif

      @if($typeLabels['result'])
        <div class="sm:col-span-2">
          <label class="mb-1 block text-sm font-medium text-ink-700">Hasil Pelaksanaan Lembur</label>
          <textarea wire:model="result" rows="4" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
          @error('result') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
      @endif

      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Tempat Tanda Tangan</label>
        <input type="text" wire:model="place" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('place') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>

      @if($documentType === 'laporan_lembur')
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Dokumentasi Pelaksanaan</label>
          <input type="file" wire:model="documentations" multiple accept="image/*" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          <p class="mt-1 text-xs text-ink-400">Opsional, dapat memilih beberapa gambar.</p>
          @error('documentations.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
      @endif

      <div class="sm:col-span-2 flex justify-end pt-2">
        <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-bps-blue-600 to-bps-green-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-all hover:from-bps-blue-700 hover:to-bps-green-700 disabled:opacity-50">
          <span wire:loading.remove wire:target="generate">Generate &amp; Download DOCX</span>
          <span wire:loading wire:target="generate">Menyiapkan dokumen...</span>
        </button>
      </div>
    </form>
  </div>
</div>
