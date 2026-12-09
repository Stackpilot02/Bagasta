@props([
    'moduleKey',
    'mainLabel' => 'Data Utama',
    'extraLabel' => null,
])

@php
    // ponytail: hitung langsung via index [module_key, parent_id] (1 query ringan per halaman); pindahkan ke cache/prop jika komponen dipakai berulang dalam satu halaman.
    $folderCount = \App\Domain\Shared\Models\ModuleFolder::query()
        ->where('module_key', $moduleKey)
        ->whereNull('parent_id')
        ->count();
@endphp

<div
  x-data="{
    moduleTab: ['folders', 'extra'].includes(new URLSearchParams(window.location.search).get('tab'))
      ? new URLSearchParams(window.location.search).get('tab')
      : 'main',
    setModuleTab(val) {
      this.moduleTab = val;
      const url = new URL(window.location);
      if (val === 'main') {
        url.searchParams.delete('tab');
        this.$nextTick(() => window.dispatchEvent(new Event('resize')));
      } else {
        url.searchParams.set('tab', val);
      }
      window.history.replaceState({}, '', url);
    }
  }"
  class="space-y-5"
>
  <div class="inline-flex flex-wrap items-center gap-1.5 rounded-2xl border border-border-200 bg-white p-1.5 shadow-xs">
    <button
      type="button"
      @click="setModuleTab('main')"
      :class="moduleTab === 'main'
        ? 'bg-bps-blue-600 text-white shadow-xs'
        : 'text-ink-600 hover:bg-surface-100 hover:text-ink-900'"
      class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all"
    >
      <x-heroicon-o-squares-2x2 class="h-4 w-4" />
      <span>{{ $mainLabel }}</span>
    </button>

    <button
      type="button"
      @click="setModuleTab('folders')"
      :class="moduleTab === 'folders'
        ? 'bg-gradient-to-r from-bps-blue-600 to-bps-green-600 text-white shadow-xs'
        : 'text-ink-600 hover:bg-bps-orange-50/70 hover:text-bps-orange-700'"
      class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all"
    >
      <x-heroicon-o-folder-open class="h-4 w-4" />
      <span>Folder Dokumen</span>
      <span
        :class="moduleTab === 'folders' ? 'bg-white/20 text-white' : 'bg-bps-orange-100 text-bps-orange-700'"
        class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums"
      >{{ $folderCount }}</span>
    </button>

    @if($extraLabel)
      <button
        type="button"
        @click="setModuleTab('extra')"
        :class="moduleTab === 'extra'
          ? 'bg-bps-blue-600 text-white shadow-xs'
          : 'text-ink-600 hover:bg-bps-blue-50 hover:text-bps-blue-700'"
        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all"
      >
        <x-heroicon-o-circle-stack class="h-4 w-4" />
        <span>{{ $extraLabel }}</span>
      </button>
    @endif
  </div>

  <div :class="moduleTab === 'main' ? 'block' : 'hidden'">
    {{ $slot }}
  </div>

  <div :class="moduleTab === 'folders' ? 'block' : 'hidden'">
    <livewire:portal.shared.module-folder-manager :module-key="$moduleKey" :key="'folder-mgr-'.$moduleKey" />
  </div>

  @if($extraLabel)
    <div :class="moduleTab === 'extra' ? 'block' : 'hidden'">
      {{ $extra }}
    </div>
  @endif
</div>
