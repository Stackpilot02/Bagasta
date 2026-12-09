@props([
    'file',
    'downloadUrl' => null,
    'previewUrl' => null,
    'ukuran' => 'sm',
])

@php
    $mimePratinjau = \App\Domain\Shared\Support\FileSource::resolvePreviewMime(
        $file->mime_type ?? null,
        $file->extension ?? null,
        $file->original_name ?? null,
    );
    $previewable = $mimePratinjau !== null;
    $unduh = $downloadUrl ?? route('files.download', $file);
    $pratinjau = $previewable ? ($previewUrl ?? route('files.preview', $file)) : null;
    $tautan = $pratinjau ?? $unduh;
    $ikon = $ukuran === 'xs' ? 'h-3.5 w-3.5' : 'h-4 w-4';
@endphp

<div class="inline-flex items-center gap-1.5">
    <button
        type="button"
        title="Pratinjau"
        data-preview-url="{{ $pratinjau }}"
        data-previewable="{{ $previewable ? '1' : '0' }}"
        data-download-url="{{ $unduh }}"
        data-mime="{{ $mimePratinjau ?? $file->mime_type }}"
        data-name="{{ $file->original_name }}"
        onclick="window.dispatchEvent(new CustomEvent('file-preview', { detail: { url: this.dataset.previewUrl, previewable: this.dataset.previewable === '1', download: this.dataset.downloadUrl, mime: this.dataset.mime, name: this.dataset.name } }))"
        class="inline-flex items-center justify-center rounded-lg border border-border-200 p-1.5 text-primary-600 transition-colors hover:bg-primary-50 hover:text-primary-800"
    >
        <x-heroicon-o-eye class="{{ $ikon }}" />
    </button>

    <a
        href="{{ $unduh }}"
        title="Unduh"
        class="inline-flex items-center justify-center rounded-lg border border-border-200 p-1.5 text-ink-600 transition-colors hover:bg-surface-100 hover:text-ink-900"
    >
        <x-heroicon-o-arrow-down-tray class="{{ $ikon }}" />
    </a>

    <button
        type="button"
        title="Salin tautan"
        data-copy="{{ $tautan }}"
        x-data="{ copied: false }"
        x-on:click="navigator.clipboard.writeText($el.dataset.copy).then(() => { copied = true; setTimeout(() => copied = false, 1500) }).catch(() => {})"
        class="inline-flex items-center gap-1 rounded-lg border border-border-200 px-2 py-1.5 text-xs font-medium text-ink-600 transition-colors hover:bg-surface-100 hover:text-ink-900"
    >
        <x-heroicon-o-link class="{{ $ikon }}" />
        <span x-show="!copied">Salin</span>
        <span x-show="copied" x-cloak class="text-success">Tersalin</span>
    </button>
</div>
