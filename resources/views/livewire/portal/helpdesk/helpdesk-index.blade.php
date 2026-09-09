<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <form wire:submit="create" class="mb-6 grid gap-4 sm:grid-cols-2">
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Kategori</label>
        <select wire:model="categoryId" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm">
          <option value="">Pilih kategori</option>
          @foreach($categories as $cat)
            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
          @endforeach
        </select>
        @error('categoryId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-ink-700">Judul Tiket</label>
        <input type="text" wire:model="title" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm" />
        @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium text-ink-700">Deskripsi</label>
        <textarea wire:model="description" rows="3" class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm"></textarea>
        @error('description') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
      </div>
      <div class="sm:col-span-2 flex justify-end">
        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">Kirim Tiket</button>
      </div>
    </form>

    <h3 class="mb-4 text-sm font-semibold text-ink-700">Tiket Terbaru</h3>
    @forelse($tickets as $ticket)
      <div class="mb-3 rounded-xl border border-border-200 bg-app-bg p-4">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-semibold text-ink-900">{{ $ticket->ticket_number }} — {{ $ticket->title }}</p>
            <p class="mt-1 text-xs text-ink-500">{{ $ticket->category->name ?? '-' }} · {{ $ticket->created_at->translatedFormat('d M Y H:i') }}</p>
            @if($ticket->description)
              <p class="mt-2 text-sm text-ink-600">{{ Str::limit($ticket->description, 150) }}</p>
            @endif
          </div>
          @php
            $statusColors = ['open' => 'bg-accent-500/10 text-accent-500', 'in_progress' => 'bg-primary-100 text-primary-700', 'resolved' => 'bg-success/10 text-success', 'closed' => 'bg-ink-100 text-ink-500'];
          @endphp
          <span class="rounded-full {{ $statusColors[$ticket->status] ?? 'bg-ink-100 text-ink-500' }} px-2.5 py-0.5 text-xs font-medium">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
        </div>
        @can('helpdesk.manage')
          <div class="mt-3 flex items-center gap-2">
            <select wire:change="assign({{ $ticket->id }}, $event.target.value)" class="rounded-lg border border-border-200 bg-white px-2 py-1 text-xs">
              <option value="">Penanggung jawab</option>
              @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ $ticket->assigned_to_id === $emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
              @endforeach
            </select>
            <select wire:change="updateStatus({{ $ticket->id }}, $event.target.value)" class="rounded-lg border border-border-200 bg-white px-2 py-1 text-xs">
              <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Open</option>
              <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
              <option value="resolved" {{ $ticket->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
              <option value="closed" {{ $ticket->status === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
          </div>
        @endcan
      </div>
    @empty
      <div class="rounded-xl border border-dashed border-border-200 bg-app-bg p-6 text-center text-sm text-ink-500">Belum ada tiket.</div>
    @endforelse
  </div>
</div>
