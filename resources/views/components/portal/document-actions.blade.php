@props([
    'documentId',
    'title',
    'file' => null,
    'downloadUrl',
    'externalUrl' => null,
    'canManage' => false,
])

@php
    // Tentukan apakah berkas dapat dipratinjau di modal yang sudah ada.
    $mimePratinjau = $file ? \App\Domain\Shared\Support\FileSource::resolvePreviewMime(
        $file->mime_type ?? null,
        $file->extension ?? null,
        $file->original_name ?? null,
    ) : null;
    $previewable = $mimePratinjau !== null;
    $previewUrl = $previewable ? route('files.preview', $file) : null;
    $tautanSalin = $previewUrl ?? $downloadUrl;
    $tombol = 'inline-flex items-center justify-center rounded-lg border border-border-200 p-1.5 text-ink-600 transition-colors hover:bg-surface-100 hover:text-ink-900 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40';
    $menuItem = 'flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-ink-700 hover:bg-surface-100 focus:bg-surface-100 focus:outline-none';
@endphp

<div
    class="flex items-center justify-end gap-1.5"
    x-data="documentActions()"
    @click.outside="close()"
    @keydown.escape.window="close()"
>
    {{-- Aksi utama selalu terlihat: pratinjau, unduh, atau buka tautan. --}}
    @if($previewable)
        <button
            type="button"
            title="Pratinjau"
            data-testid="document-action-preview"
            data-preview-url="{{ $previewUrl }}"
            data-previewable="1"
            data-download-url="{{ $downloadUrl }}"
            data-mime="{{ $mimePratinjau }}"
            data-name="{{ $file->original_name }}"
            onclick="window.dispatchEvent(new CustomEvent('file-preview', { detail: { url: this.dataset.previewUrl, previewable: this.dataset.previewable === '1', download: this.dataset.downloadUrl, mime: this.dataset.mime, name: this.dataset.name } }))"
            class="inline-flex items-center justify-center rounded-lg border border-border-200 p-1.5 text-primary-600 transition-colors hover:bg-primary-50 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
        >
            <x-heroicon-o-eye class="h-3.5 w-3.5" />
            <span class="sr-only">Pratinjau {{ $title }}</span>
        </button>
    @elseif($externalUrl && ! $file)
        <a
            href="{{ $externalUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            title="Buka tautan dokumen"
            data-testid="document-action-primary-link"
            class="inline-flex items-center gap-1 rounded-lg bg-bps-orange-50 px-2.5 py-1.5 text-xs font-semibold text-bps-orange-700 transition-colors hover:bg-bps-orange-100 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"
        >
            <x-heroicon-o-arrow-top-right-on-square class="h-3.5 w-3.5" />
            <span>Buka Tautan</span>
        </a>
    @else
        <a href="{{ $downloadUrl }}" title="Unduh dokumen" data-testid="document-action-primary-download" class="{{ $tombol }}">
            <x-heroicon-o-arrow-down-tray class="h-3.5 w-3.5" />
            <span class="sr-only">Unduh {{ $title }}</span>
        </a>
    @endif

    <div class="relative">
        <button
            type="button"
            x-ref="trigger"
            data-testid="document-more-actions"
            aria-haspopup="menu"
            aria-label="Aksi dokumen"
            :aria-expanded="open ? 'true' : 'false'"
            @click="toggle()"
            @keydown.arrow-down.prevent="openAt(0)"
            @keydown.arrow-up.prevent="openAt(-1)"
            class="{{ $tombol }}"
        >
            <x-heroicon-o-ellipsis-vertical class="h-3.5 w-3.5" />
            <span class="sr-only">Aksi dokumen {{ $title }}</span>
        </button>

        <div
            x-ref="menu"
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            role="menu"
            aria-label="Aksi dokumen"
            @keydown.arrow-down.prevent="move(1)"
            @keydown.arrow-up.prevent="move(-1)"
            @keydown.tab="close()"
            class="absolute right-0 z-30 mt-1 w-48 origin-top-right rounded-xl border border-border-200 bg-white py-1 shadow-lg"
        >
            <a href="{{ $downloadUrl }}" role="menuitem" data-testid="document-action-download" class="{{ $menuItem }}">
                <x-heroicon-o-arrow-down-tray class="h-3.5 w-3.5 text-ink-500" />
                <span>Unduh</span>
            </a>

            <button
                type="button"
                role="menuitem"
                data-testid="document-action-copy"
                data-copy="{{ $tautanSalin }}"
                @click="copyLink($event)"
                class="{{ $menuItem }}"
            >
                <x-heroicon-o-link class="h-3.5 w-3.5 text-ink-500" />
                <span x-show="! copied">Salin Link</span>
                <span x-show="copied" x-cloak class="text-success">Tersalin</span>
            </button>

            @if($externalUrl)
                <a
                    href="{{ $externalUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    role="menuitem"
                    data-testid="document-action-open-link"
                    class="{{ $menuItem }}"
                >
                    <x-heroicon-o-arrow-top-right-on-square class="h-3.5 w-3.5 text-ink-500" />
                    <span>Buka Tautan</span>
                </a>
            @endif

            @if($canManage)
                <div class="my-1 border-t border-border-200" role="separator"></div>

                <button
                    type="button"
                    role="menuitem"
                    data-testid="document-action-rename"
                    wire:click="openRenameDocument({{ $documentId }})"
                    @click="close()"
                    class="{{ $menuItem }}"
                >
                    <x-heroicon-o-pencil class="h-3.5 w-3.5 text-ink-500" />
                    <span>Rename</span>
                </button>

                <button
                    type="button"
                    role="menuitem"
                    data-testid="document-action-edit"
                    wire:click="openEditDocument({{ $documentId }})"
                    @click="close()"
                    class="{{ $menuItem }}"
                >
                    <x-heroicon-o-pencil-square class="h-3.5 w-3.5 text-ink-500" />
                    <span>Edit Metadata</span>
                </button>

                <button
                    type="button"
                    role="menuitem"
                    data-testid="document-action-delete"
                    wire:click="deleteDocument({{ $documentId }})"
                    wire:confirm="Hapus dokumen '{{ $title }}'?"
                    @click="close()"
                    class="{{ $menuItem }} text-danger hover:bg-red-50 focus:bg-red-50"
                >
                    <x-heroicon-o-trash class="h-3.5 w-3.5" />
                    <span>Hapus</span>
                </button>
            @endif
        </div>
    </div>
</div>

@once
    <script>
        if (typeof window.documentActions === 'undefined') {
            window.documentActions = function () {
                return {
                    open: false,
                    focusIndex: 0,
                    copied: false,
                    toggle() {
                        this.open ? this.close() : this.openMenu();
                    },
                    openMenu() {
                        this.open = true;
                        this.focusIndex = 0;
                    },
                    close() {
                        this.open = false;
                    },
                    items() {
                        if (! this.$refs.menu) {
                            return [];
                        }
                        return Array.from(this.$refs.menu.querySelectorAll('[role="menuitem"]'));
                    },
                    move(delta) {
                        const items = this.items();
                        if (! items.length) {
                            return;
                        }
                        this.focusIndex = (this.focusIndex + delta + items.length) % items.length;
                        items[this.focusIndex]?.focus();
                    },
                    openAt(index) {
                        this.open = true;
                        const items = this.items();
                        if (! items.length) {
                            return;
                        }
                        this.focusIndex = index < 0 ? items.length - 1 : Math.min(index, items.length - 1);
                        this.$nextTick(() => this.items()[this.focusIndex]?.focus());
                    },
                    copyLink(event) {
                        const value = event.currentTarget.dataset.copy || '';
                        navigator.clipboard.writeText(value).then(() => {
                            this.copied = true;
                            setTimeout(() => { this.copied = false; }, 1500);
                        }).catch(() => {
                            // Clipboard dapat diblokir browser; tautan tetap tersedia di menu unduh.
                        });
                    },
                };
            };
        }
    </script>
@endonce
