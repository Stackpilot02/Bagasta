<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="grid w-full grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-medium text-ink-500">Cari Pegawai (Nama, NIP, Email)</label>
          <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Ketik kata kunci pencarian..." />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-ink-500">Filter Tim</label>
          <select wire:model.live="teamId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            <option value="">Semua Tim</option>
            @foreach($this->teams as $team)
              <option value="{{ $team->id }}">{{ $team->name }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-border-200 text-sm text-left">
        <thead class="bg-gray-50 text-xs font-semibold text-gray-600">
          <tr>
            <th class="px-6 py-3.5">Pegawai</th>
            <th class="px-6 py-3.5">NIP</th>
            <th class="px-6 py-3.5">Tim / Unit</th>
            <th class="px-6 py-3.5">Jabatan</th>
            <th class="px-6 py-3.5">Pangkat / Gol.</th>
            <th class="px-6 py-3.5">Kontak</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @forelse($this->employees as $emp)
            <tr class="hover:bg-gray-50 transition-colors">
              <td class="px-6 py-4 font-medium text-ink-900">
                <div class="flex items-center gap-3">
                  <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 text-xs font-semibold text-primary-700">
                    {{ strtoupper(substr($emp->name, 0, 2)) }}
                  </span>
                  <div>
                    <div class="font-semibold text-ink-900">{{ $emp->name }}</div>
                    <div class="text-xs text-ink-400">{{ $emp->employment_status }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-ink-600 font-mono text-xs">{{ $emp->nip }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $emp->team?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">{{ $emp->position?->name ?? '-' }}</td>
              <td class="px-6 py-4 text-ink-700">
                @if($emp->rank || $emp->grade)
                  <span>{{ $emp->rank?->name }} ({{ $emp->grade?->code }})</span>
                @else
                  -
                @endif
              </td>
              <td class="px-6 py-4 text-ink-600 text-xs">
                <div>{{ $emp->email ?? '-' }}</div>
                <div class="text-ink-400">{{ $emp->phone ?? '' }}</div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-400">
                Tidak ada data pegawai yang cocok dengan kriteria pencarian.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="border-t border-border-200 px-6 py-3">
      {{ $this->employees->links() }}
    </div>
  </div>
</div>
