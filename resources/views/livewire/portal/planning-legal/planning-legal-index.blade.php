<div>
  <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-1 flex-col gap-3 sm:flex-row">
      <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari judul atau nomor dokumen..." class="w-full max-w-sm rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 placeholder:text-ink-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500" />
      <select wire:model.live="category" class="rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-700 focus:border-primary-500 focus:outline-none">
        <option value="">Semua Kategori</option>
        <option value="SOP">SOP</option>
        <option value="SK">SK</option>
        <option value="Perjanjian">Perjanjian / MoU</option>
        <option value="Surat Edaran">Surat Edaran</option>
        <option value="Rencana Kerja">Rencana Kerja</option>
      </select>
    </div>
  </div>

  <div class="overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-ink-700">
        <thead class="border-b border-border-200 bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
          <tr>
            <th class="px-6 py-3.5">Dokumen</th>
            <th class="px-6 py-3.5">Nomor</th>
            <th class="px-6 py-3.5">Kategori</th>
            <th class="px-6 py-3.5">Status</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200">
          @forelse($documents as $doc)
            <tr class="hover:bg-surface-100/50">
              <td class="px-6 py-4 font-medium text-ink-900">{{ $doc->title }}</td>
              <td class="px-6 py-4 text-ink-600">{{ $doc->document_number ?? '-' }}</td>
              <td class="px-6 py-4"><span class="rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700">{{ $doc->category }}</span></td>
              <td class="px-6 py-4">
                @if($doc->is_active)
                  <span class="inline-flex items-center rounded-full bg-success/10 px-2 py-0.5 text-xs font-medium text-success">Aktif</span>
                @else
                  <span class="inline-flex items-center rounded-full bg-ink-100 px-2 py-0.5 text-xs font-medium text-ink-600">Arsip</span>
                @endif
              </td>
              <td class="px-6 py-4 text-right text-xs font-semibold text-primary-600">
                @if($doc->file_id)
                  <a href="{{ route('files.download', $doc->file_id) }}" class="hover:text-primary-800">Unduh</a>
                @else
                  -
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-6 py-8 text-center text-sm text-ink-500">Belum ada dokumen perencanaan dan hukum.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($documents->hasPages())
      <div class="border-t border-border-200 px-6 py-4">
        {{ $documents->links() }}
      </div>
    @endif
  </div>
</div>
