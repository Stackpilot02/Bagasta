<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    @can('dokumentasi.manage')
      <form wire:submit="create" class="mb-6 grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Kegiatan</label>
          <select wire:model="activityId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm">
            <option value="">Pilih kegiatan</option>
            @foreach($activities as $act)
              <option value="{{ $act->id }}">{{ $act->code }} - {{ $act->name }}</option>
            @endforeach
          </select>
          @error('activityId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-ink-700">Judul Dokumentasi</label>
          <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
          @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-sm font-medium text-ink-700">Deskripsi</label>
          <textarea wire:model="description" rows="2" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
        </div>
        <div class="sm:col-span-2 flex justify-end">
          <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">Simpan Dokumentasi</button>
        </div>
      </form>
    @endcan

    <h3 class="mb-4 text-sm font-semibold text-ink-700">Dokumentasi Kegiatan</h3>
    @forelse($activities as $activity)
      <div class="mb-4 rounded-xl border border-border-200 bg-app-bg p-4">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-semibold text-ink-900">{{ $activity->code }} — {{ $activity->name }}</p>
            <p class="mt-1 text-xs text-ink-500">{{ $activity->start_date?->translatedFormat('d M Y') ?? '-' }} · {{ $activity->location ?? '-' }}</p>
          </div>
          <span class="rounded-full bg-primary-100 px-2.5 py-0.5 text-xs font-medium text-primary-700">{{ $activity->documentations->count() }} Dokumen</span>
        </div>
        @if($activity->documentations->isNotEmpty())
          <div class="mt-3 space-y-2 border-t border-border-200 pt-3">
            @foreach($activity->documentations as $doc)
              <div class="text-xs text-ink-600">
                <span class="font-medium text-ink-800">{{ $doc->title }}</span>: {{ $doc->description ?? '-' }}
              </div>
            @endforeach
          </div>
        @endif
      </div>
    @empty
      <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">Belum ada kegiatan.</div>
    @endforelse
  </div>
</div>
