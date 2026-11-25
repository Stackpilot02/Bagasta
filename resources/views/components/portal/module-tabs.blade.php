@props([
    'moduleKey',
    'mainLabel' => 'Data Utama',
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
    moduleTab: new URLSearchParams(window.location.search).get('tab') === 'folders' ? 'folders' : 'main',
    setModuleTab(val) {
      this.moduleTab = val;
      const url = new URL(window.location);
      if (val === 'folders') {
        url.searchParams.set('tab', 'folders');
      } else {
        url.searchParams.delete('tab');
        this.$nextTick(() => window.dispatchEvent(new Event('resize')));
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
  </div>

  <div :class="moduleTab === 'main' ? 'block' : 'hidden'">
    {{ $slot }}
  </div>

  <div :class="moduleTab === 'folders' ? 'block' : 'hidden'">
    <livewire:portal.shared.module-folder-manager :module-key="$moduleKey" :key="'folder-mgr-'.$moduleKey" />
  </div>
</div>
