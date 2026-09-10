<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div class="flex gap-2 rounded-lg bg-surface-100 p-1">
        <button type="button" wire:click="setTab('incoming')" class="rounded-md px-3 py-1.5 text-sm font-medium {{ $activeTab === 'incoming' ? 'bg-white text-primary-700 shadow-sm' : 'text-ink-600' }}">Surat Masuk</button>
        <button type="button" wire:click="setTab('outgoing')" class="rounded-md px-3 py-1.5 text-sm font-medium {{ $activeTab === 'outgoing' ? 'bg-white text-primary-700 shadow-sm' : 'text-ink-600' }}">Surat Keluar</button>
      </div>
      <div class="flex flex-wrap items-end gap-3">
        <div class="w-72">
          <label class="mb-1 block text-xs font-medium text-ink-500">Cari Surat</label>
          <input type="text" wire:model.live.debounce.300ms="search" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" placeholder="Nomor, pengirim/penerima, perihal..." />
        </div>
        @can('persuratan.manage')
        <button type="button" wire:click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-800">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
          Catat Surat
        </button>
        @endcan
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-border-200 bg-white shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-border-200 text-sm text-left">
        <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
          <tr>
            <th class="px-6 py-3.5">Nomor Surat</th>
            <th class="px-6 py-3.5">Tanggal</th>
            <th class="px-6 py-3.5">{{ $activeTab === 'incoming' ? 'Pengirim' : 'Penerima' }}</th>
            <th class="px-6 py-3.5">Perihal</th>
            <th class="px-6 py-3.5 text-right">File</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200 bg-white">
          @if($activeTab === 'incoming')
            @forelse($this->incomingLetters as $letter)
              <tr class="hover:bg-surface-100 transition-colors">
                <td class="px-6 py-4 font-mono text-xs text-ink-700">{{ $letter->letter_number }}</td>
                <td class="px-6 py-4 text-xs text-ink-600">
                  <div>Surat: {{ $letter->letter_date->format('d/m/Y') }}</div>
                  <div class="text-ink-400">Terima: {{ $letter->received_date->format('d/m/Y') }}</div>
                </td>
                <td class="px-6 py-4 text-ink-700">{{ $letter->sender }}</td>
                <td class="px-6 py-4 text-ink-900"><div class="max-w-xl line-clamp-2">{{ $letter->subject }}</div></td>
                <td class="px-6 py-4 text-right">
                  @if($letter->file)
                    <a href="{{ route('files.download', $letter->file->id) }}" class="inline-flex items-center gap-1 rounded border px-2.5 py-1 text-xs font-medium text-primary-700 hover:bg-primary-50">Unduh</a>
                  @else
                    <span class="text-xs text-ink-400">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-ink-400">Tidak ada surat masuk.</td></tr>
            @endforelse
          @else
            @forelse($this->outgoingLetters as $letter)
              <tr class="hover:bg-surface-100 transition-colors">
                <td class="px-6 py-4 font-mono text-xs text-ink-700">{{ $letter->letter_number }}</td>
                <td class="px-6 py-4 text-xs text-ink-600">{{ $letter->letter_date->format('d/m/Y') }}</td>
                <td class="px-6 py-4 text-ink-700">{{ $letter->recipient }}</td>
                <td class="px-6 py-4 text-ink-900"><div class="max-w-xl line-clamp-2">{{ $letter->subject }}</div></td>
                <td class="px-6 py-4 text-right">
                  @if($letter->file)
                    <a href="{{ route('files.download', $letter->file->id) }}" class="inline-flex items-center gap-1 rounded border px-2.5 py-1 text-xs font-medium text-primary-700 hover:bg-primary-50">Unduh</a>
                  @else
                    <span class="text-xs text-ink-400">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-ink-400">Tidak ada surat keluar.</td></tr>
            @endforelse
          @endif
        </tbody>
      </table>
    </div>
    <div class="border-t border-border-200 px-6 py-3">
      @if($activeTab === 'incoming')
        {{ $this->incomingLetters->links() }}
      @else
        {{ $this->outgoingLetters->links() }}
      @endif
    </div>
  </div>

  @if($showForm)
  <div class="fixed inset-0 z-50 overflow-y-auto bg-ink-900/40 backdrop-blur-sm" wire:click.self="closeForm">
    <div class="flex min-h-full items-center justify-center p-4">
      <div class="relative w-full max-w-lg rounded-2xl border border-border-200 bg-white p-6 shadow-2xl">
        <h2 class="mb-4 text-lg font-semibold text-ink-900">Catat {{ $activeTab === 'incoming' ? 'Surat Masuk' : 'Surat Keluar' }}</h2>
        <form wire:submit="save" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-ink-500">Nomor Surat *</label>
            <input type="text" wire:model="letterNumber" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-ink-500">Tanggal Surat *</label>
              <input type="date" wire:model="letterDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            </div>
            @if($activeTab === 'incoming')
            <div>
              <label class="block text-xs font-medium text-ink-500">Tanggal Terima *</label>
              <input type="date" wire:model="receivedDate" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
            </div>
            @endif
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">{{ $activeTab === 'incoming' ? 'Pengirim' : 'Penerima' }} *</label>
            <input type="text" wire:model="party" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required />
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">Perihal *</label>
            <textarea wire:model="subject" rows="3" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" required></textarea>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-500">File Surat</label>
            <input type="file" wire:model="fileUpload" class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
          </div>
          <div class="flex justify-end gap-3 pt-4 border-t border-border-200">
            <button type="button" wire:click="closeForm" class="rounded-lg border px-4 py-2 text-sm text-ink-700">Batal</button>
            <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
</div>
