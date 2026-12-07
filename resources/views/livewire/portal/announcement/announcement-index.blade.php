<x-portal.module-tabs module-key="pengumuman" main-label="Papan Pengumuman">
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    @can('pengumuman.manage')
      <form wire:submit="create" class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-sm font-medium text-ink-700">Judul</label>
          <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-sm font-medium text-ink-700">Isi Pengumuman</label>
          <textarea wire:model="body" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
          @error('body') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Prioritas</label>
          <select wire:model="priority" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm">
            <option value="normal">Normal</option>
            <option value="penting">Penting</option>
            <option value="mendesak">Mendesak</option>
          </select>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Berlaku Hingga</label>
          <input type="date" wire:model="expiresAt" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        </div>
        <div class="sm:col-span-2 flex justify-end">
          <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">Terbitkan</button>
        </div>
      </form>
    @endcan

    <h3 class="mb-4 text-sm font-semibold text-ink-700">Pengumuman Aktif</h3>
    @forelse($announcements as $item)
      <div class="mb-3 rounded-xl border border-border-200 bg-app-bg p-4">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-semibold text-ink-900">{{ $item->title }}</p>
            <p class="mt-1 text-xs text-ink-500">{{ $item->publish_at->translatedFormat('d M Y H:i') }}{{ $item->expires_at ? ' · Berlaku hingga '.$item->expires_at->format('d M Y') : '' }}</p>
            <p class="mt-2 text-sm text-ink-600">{{ Str::limit($item->body, 200) }}</p>
          </div>
          <span class="rounded-full {{ $item->priority === 'mendesak' ? 'bg-danger/10 text-danger' : ($item->priority === 'penting' ? 'bg-accent-500/10 text-accent-500' : 'bg-ink-100 text-ink-600') }} px-2.5 py-0.5 text-xs font-medium">{{ ucfirst($item->priority) }}</span>
        </div>
      </div>
    @empty
      <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">Belum ada pengumuman.</div>
    @endforelse
  </div>
</x-portal.module-tabs>
