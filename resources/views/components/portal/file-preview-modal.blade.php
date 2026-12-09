<div
    x-data="{ open: false, url: '', previewable: false, download: '', mime: '', name: '' }"
    x-on:file-preview.window="open = true; url = $event.detail.url; previewable = $event.detail.previewable; download = $event.detail.download; mime = $event.detail.mime; name = $event.detail.name"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[60] flex items-center justify-center bg-ink-900/60 p-4 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    @click.self="open = false"
>
    <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-border-200 bg-white shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-border-200 px-5 py-3">
            <p class="truncate text-sm font-semibold text-ink-800" x-text="name"></p>
            <div class="flex shrink-0 items-center gap-2">
                <a
                    :href="url"
                    x-show="previewable"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-lg border border-border-200 px-2.5 py-1.5 text-xs font-medium text-ink-700 transition-colors hover:bg-surface-100"
                >
                    <x-heroicon-o-arrow-top-right-on-square class="h-3.5 w-3.5" />
                    <span>Buka tab baru</span>
                </a>
                <button
                    type="button"
                    x-on:click="open = false"
                    title="Tutup"
                    class="inline-flex items-center justify-center rounded-lg p-1.5 text-ink-500 transition-colors hover:bg-surface-100 hover:text-ink-900"
                >
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>
        </div>

        <div class="min-h-0 flex-1 bg-surface-100">
            <template x-if="open && previewable && mime === 'application/pdf'">
                <iframe :src="url" title="Pratinjau dokumen" class="h-[80vh] w-full border-0"></iframe>
            </template>

            <template x-if="open && previewable && mime.startsWith('image/')">
                <div class="flex h-[80vh] items-center justify-center p-4">
                    <img :src="url" :alt="name" class="max-h-full max-w-full object-contain" />
                </div>
            </template>

            <template x-if="open && !previewable">
                <div class="flex h-[40vh] flex-col items-center justify-center gap-3 p-8 text-center">
                    <x-heroicon-o-document class="h-12 w-12 text-ink-300" />
                    <p class="text-sm text-ink-500">Jenis berkas ini tidak dapat dipratinjau di browser. Silakan unduh berkasnya.</p>
                    <a :href="download" class="inline-flex items-center gap-1.5 rounded-lg bg-bps-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-bps-blue-700">
                        <x-heroicon-o-arrow-down-tray class="h-4 w-4" />
                        <span>Unduh Berkas</span>
                    </a>
                </div>
            </template>
        </div>
    </div>
</div>
