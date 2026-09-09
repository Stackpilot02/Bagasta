<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <div class="mb-4 flex items-center justify-between gap-3">
      <h3 class="text-sm font-semibold text-ink-700">Daftar Template Dokumen</h3>
      <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari template..." class="rounded-lg border border-border-200 bg-surface-100 px-3 py-1.5 text-sm" />
    </div>

    <div class="overflow-x-auto">
      <table class="min-w-full text-left text-sm text-ink-700">
        <thead>
          <tr class="border-b border-border-200 text-xs font-semibold uppercase tracking-wider text-ink-500">
            <th class="pb-2 pr-4">Kode</th>
            <th class="pb-2 pr-4">Nama Template</th>
            <th class="pb-2 pr-4">Tipe Dokumen</th>
            <th class="pb-2 pr-4">Versi</th>
            <th class="pb-2 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($templates as $tpl)
            <tr class="border-b border-border-200 last:border-0">
              <td class="py-2 pr-4 font-mono text-xs">{{ $tpl->code }}</td>
              <td class="py-2 pr-4 font-medium text-ink-900">{{ $tpl->name }}</td>
              <td class="py-2 pr-4">{{ $tpl->document_type }}</td>
              <td class="py-2 pr-4">{{ $tpl->version }}</td>
              <td class="py-2 text-right">
                <a href="{{ route('generator.overtime') }}" class="inline-flex items-center gap-1 rounded-lg border border-border-200 bg-white px-2 py-1 text-xs font-medium text-ink-700 hover:bg-surface-100">
                  Gunakan
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-4 text-center text-sm text-ink-500">Belum ada template dokumen.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
