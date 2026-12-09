<div class="space-y-5">
    <div class="relative overflow-hidden rounded-2xl border border-bps-blue-500/20 bg-white p-5 shadow-sm lg:p-6">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-bps-blue-600 via-bps-green-600 to-bps-orange-500"></div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-xs font-semibold text-ink-600">Cari Nama Berkas</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Ketik nama berkas..."
                    class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20"
                />
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-ink-600">Asal Menu</label>
                <select
                    wire:model.live="sourceModule"
                    class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20"
                >
                    <option value="">Semua Asal</option>
                    @foreach($this->sourceOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-ink-600">Urutkan</label>
                <select
                    wire:model.live="sort"
                    class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20"
                >
                    <option value="desc">Terbaru diubah</option>
                    <option value="asc">Terlama diubah</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-ink-600">Diubah Dari</label>
                <input
                    type="date"
                    wire:model.live="dateFrom"
                    class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20"
                />
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-ink-600">Diubah Sampai</label>
                <input
                    type="date"
                    wire:model.live="dateTo"
                    class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20"
                />
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-ink-600">Baris per Halaman</label>
                <select
                    wire:model.live="perPage"
                    class="w-full rounded-xl border border-border-200 bg-white px-3.5 py-2 text-sm text-ink-800 focus:border-bps-blue-500 focus:ring-2 focus:ring-bps-blue-500/20"
                >
                    <option value="15">15</option>
                    <option value="30">30</option>
                    <option value="50">50</option>
                </select>
            </div>
        </div>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
        <div class="bps-tricolor-bar h-1 w-full"></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border-200 text-left text-sm">
                <thead class="bg-surface-100 text-xs font-semibold text-ink-600">
                    <tr>
                        <th class="px-6 py-3.5">Nama Berkas</th>
                        <th class="px-6 py-3.5">Asal</th>
                        <th class="px-6 py-3.5">Pengunggah</th>
                        <th class="px-6 py-3.5">Ukuran</th>
                        <th class="px-6 py-3.5">Diubah</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-200 bg-white">
                    @forelse($this->files as $file)
                        <tr class="transition-colors hover:bg-bps-blue-50/40">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-ink-900">{{ $file->original_name }}</div>
                                @if($file->external_url)
                                    <a href="{{ $file->external_url }}" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-block text-xs text-bps-blue-700 hover:underline">
                                        Buka tautan eksternal
                                    </a>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full bg-bps-blue-50 px-2.5 py-0.5 text-xs font-semibold text-bps-blue-700">
                                    {{ $file->source_label ?: \App\Domain\Shared\Support\FileSource::labelFor($file->source_module ?? 'lainnya') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-ink-600">
                                {{ $file->uploader?->name ?? $file->uploader?->username ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-ink-600">
                                {{ number_format(max(1, $file->size_bytes / 1024), 0, ',', '.') }} KB
                            </td>
                            <td class="px-6 py-4 text-xs text-ink-600">
                                {{ $file->updated_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end">
                                    <x-portal.file-actions :file="$file" ukuran="xs" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-400">
                                Belum ada berkas yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-border-200 px-6 py-3">
            {{ $this->files->links() }}
        </div>
    </div>
</div>
