<div>
  <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="relative max-w-sm flex-1">
      <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, username, atau email..." class="w-full rounded-lg border border-border-200 bg-white px-3 py-2 text-sm text-ink-900 placeholder:text-ink-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500" />
    </div>
    @can('system.manage_users')
      <a href="/admin/users" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-600">
        <x-heroicon-o-plus class="h-4 w-4" /> Kelola di Admin Panel
      </a>
    @endcan
  </div>

  <div class="overflow-hidden rounded-2xl border border-border-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-ink-700">
        <thead class="border-b border-border-200 bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
          <tr>
            <th class="px-6 py-3.5">Pengguna</th>
            <th class="px-6 py-3.5">Pegawai Terkait</th>
            <th class="px-6 py-3.5">Role</th>
            <th class="px-6 py-3.5">Status</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border-200">
          @forelse($users as $user)
            <tr class="hover:bg-surface-100/50">
              <td class="px-6 py-4">
                <div class="font-medium text-ink-900">{{ $user->name }}</div>
                <div class="text-xs text-ink-500">{{ $user->username }} &middot; {{ $user->email }}</div>
              </td>
              <td class="px-6 py-4">
                @if($user->employee)
                  <div class="font-medium text-ink-800">{{ $user->employee->name }}</div>
                  <div class="text-xs text-ink-500">{{ $user->employee->team->name ?? '-' }} &middot; {{ $user->employee->position->name ?? '-' }}</div>
                @else
                  <span class="text-xs text-ink-400">Tidak terkait</span>
                @endif
              </td>
              <td class="px-6 py-4">
                <div class="flex flex-wrap gap-1">
                  @forelse($user->roles as $role)
                    <span class="rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">{{ $role->name }}</span>
                  @empty
                    <span class="text-xs text-ink-400">-</span>
                  @endforelse
                </div>
              </td>
              <td class="px-6 py-4">
                @if($user->is_active)
                  <span class="inline-flex items-center rounded-full bg-success/10 px-2 py-0.5 text-xs font-medium text-success">Aktif</span>
                @else
                  <span class="inline-flex items-center rounded-full bg-danger/10 px-2 py-0.5 text-xs font-medium text-danger">Nonaktif</span>
                @endif
              </td>
              <td class="px-6 py-4 text-right">
                @can('system.manage_users')
                  <a href="/admin/users/{{ $user->id }}/edit" class="text-xs font-semibold text-primary-600 hover:text-primary-800">Edit</a>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-6 py-8 text-center text-sm text-ink-500">Tidak ada data pengguna ditemukan.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($users->hasPages())
      <div class="border-t border-border-200 px-6 py-4">
        {{ $users->links() }}
      </div>
    @endif
  </div>
</div>
