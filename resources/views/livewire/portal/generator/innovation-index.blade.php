<div>
  <h1 class="text-lg font-bold text-ink-900">BAGASTA Generator</h1>

  <div class="mt-4 flex flex-wrap gap-2">
    @foreach($this->categories as $key => $label)
      <button type="button" wire:click="selectTab('{{ $key }}')" class="rounded-lg border px-3 py-2 text-sm {{ $activeTab === $key ? 'border-primary-600 bg-primary-50 font-semibold text-primary-700' : 'border-border-200 text-ink-600' }}">
        {{ $label }}
      </button>
    @endforeach
  </div>

  <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($this->innovations as $innovation)
      <article wire:key="innovation-{{ $innovation->id }}" class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-ink-900">{{ $innovation->title }}</h3>
        <p class="mt-2 text-xs text-ink-500">{{ $innovation->description }}</p>
      </article>
    @empty
      <p class="col-span-full text-sm text-ink-500">Belum ada kartu inovasi pada tab ini.</p>
    @endforelse
  </div>
</div>
