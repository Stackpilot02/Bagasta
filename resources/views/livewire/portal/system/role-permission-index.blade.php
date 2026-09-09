<div class="space-y-6">
  <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="text-base font-semibold text-ink-900">Matriks Role & Permission</h2>
        <p class="mt-1 text-sm text-ink-500">Ringkasan hak akses yang aktif di portal BAGASTA.</p>
      </div>
      @canany(['system.manage_roles', 'system.manage_permissions'])
        <a href="/admin/users" class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600">
          Kelola User Role
        </a>
      @endcanany
    </div>
  </div>

  <div class="grid gap-4 lg:grid-cols-2">
    @foreach($roles as $role)
      <div class="rounded-2xl border border-border-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between gap-3">
          <h3 class="text-sm font-semibold text-ink-900">{{ $role->name }}</h3>
          <span class="rounded-full bg-surface-100 px-2.5 py-0.5 text-xs font-medium text-ink-600">{{ $role->permissions->count() }} permission</span>
        </div>

        <div class="flex flex-wrap gap-1.5">
          @forelse($role->permissions->sortBy('name') as $permission)
            <span class="rounded-full bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700">{{ $permission->name }}</span>
          @empty
            <span class="text-sm text-ink-400">Belum ada permission.</span>
          @endforelse
        </div>
      </div>
    @endforeach
  </div>
</div>
