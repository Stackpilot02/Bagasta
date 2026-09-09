<div>
  <div class="rounded-2xl border border-border-200 bg-white p-5 lg:p-6">
    <h3 class="mb-4 text-sm font-semibold text-ink-700">Daftar Aktivitas Sistem (Audit Log)</h3>
    <div class="overflow-x-auto">
      <table class="min-w-full text-left text-sm text-ink-700">
        <thead>
          <tr class="border-b border-border-200 text-xs font-semibold uppercase tracking-wider text-ink-500">
            <th class="pb-2 pr-4">Waktu</th>
            <th class="pb-2 pr-4">Pengguna</th>
            <th class="pb-2 pr-4">Aksi</th>
            <th class="pb-2 pr-4">Entitas</th>
            <th class="pb-2 pr-4">IP Address</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $log)
            <tr class="border-b border-border-200 last:border-0">
              <td class="py-2 pr-4 text-xs text-ink-500">{{ $log->created_at?->translatedFormat('d M Y H:i:s') ?? '-' }}</td>
              <td class="py-2 pr-4 font-medium text-ink-900">{{ $log->user->username ?? '-' }}</td>
              <td class="py-2 pr-4"><span class="rounded bg-surface-100 px-1.5 py-0.5 text-xs">{{ $log->action }}</span></td>
              <td class="py-2 pr-4 text-xs">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
              <td class="py-2 pr-4 text-xs font-mono text-ink-500">{{ $log->ip_address ?? '-' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-4 text-center text-sm text-ink-500">Belum ada aktivitas tercatat.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
