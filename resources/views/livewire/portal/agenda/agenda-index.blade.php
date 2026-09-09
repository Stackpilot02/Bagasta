<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    @can('agenda.manage')
      <form wire:submit="create" class="mb-6 grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Judul</label>
          <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Kategori</label>
          <select wire:model="category" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm">
            <option value="umum">Umum</option>
            <option value="rapat">Rapat</option>
            <option value="acara">Acara</option>
          </select>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Mulai</label>
          <input type="datetime-local" wire:model="startsAt" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          @error('startsAt') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Selesai</label>
          <input type="datetime-local" wire:model="endsAt" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Lokasi</label>
          <input type="text" wire:model="location" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-sm font-medium text-ink-700">Deskripsi</label>
          <textarea wire:model="description" rows="2" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
        </div>
        <div class="sm:col-span-2 flex justify-end">
          <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">Tambah Agenda</button>
        </div>
      </form>
    @endcan

    <h3 class="mb-4 text-sm font-semibold text-ink-700">Agenda Mendatang</h3>
    @forelse($events as $event)
      <div class="mb-3 rounded-xl border border-border-200 bg-app-bg p-4">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-semibold text-ink-900">{{ $event->title }}</p>
            <p class="mt-1 text-xs text-ink-500">{{ $event->starts_at->translatedFormat('d M Y H:i') }}{{ $event->ends_at ? ' - '.$event->ends_at->format('H:i') : '' }} · {{ $event->location ?? '-' }}</p>
            @if($event->description)
              <p class="mt-2 text-sm text-ink-600">{{ Str::limit($event->description, 150) }}</p>
            @endif
          </div>
          <span class="rounded-full bg-primary-100 px-2.5 py-0.5 text-xs font-medium text-primary-700">{{ $event->category }}</span>
        </div>
      </div>
    @empty
      <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">Belum ada agenda mendatang.</div>
    @endforelse
  </div>
</div>
