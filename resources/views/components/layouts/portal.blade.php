<!doctype html>
<html lang="id" class="h-full bg-app-bg">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? config('app.name', 'BAGASTA') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  @stack('styles')
</head>
<body class="h-full font-sans text-ink-800 antialiased">
  <div class="relative min-h-full" x-data="{ openSidebar: false, openUserMenu: false }">
    <div
      x-show="openSidebar"
      x-transition:enter="transition-opacity duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition-opacity duration-150"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      class="fixed inset-0 z-40 bg-ink-900/40 lg:hidden"
      @click="openSidebar = false"
    ></div>

    <aside
      :class="openSidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
      class="fixed inset-y-0 left-0 z-50 flex w-[240px] flex-col border-r border-border-200 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
    >
      <div class="flex h-16 items-center gap-3 border-b border-border-200 px-5">
        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-700 text-xs font-bold text-white">B</div>
        <div class="min-w-0">
          <div class="truncate text-[15px] font-semibold text-ink-900">BAGASTA</div>
          <div class="truncate text-xs text-ink-500">Satu Portal, Semua Layanan</div>
        </div>
      </div>

      <nav class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="space-y-0.5 text-sm font-medium">
          <li>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-ink-600 hover:bg-surface-100 hover:text-ink-800">
              <x-heroicon-o-home class="h-5 w-5 shrink-0" />
              Dashboard
            </a>
          </li>
        </ul>

        <div class="mt-6 mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-400">Layanan</div>
        <ul class="space-y-0.5 text-sm font-medium">
          <li><a href="{{ route('employee.directory') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('employee.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-users class="h-5 w-5 shrink-0" /> Kepegawaian</a></li>
          <li><a href="{{ route('finance.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('finance.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-banknotes class="h-5 w-5 shrink-0" /> Keuangan</a></li>
          <li><a href="{{ route('performance.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('performance.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-chart-bar class="h-5 w-5 shrink-0" /> Kinerja Pegawai</a></li>
          <li><a href="{{ route('asset.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('asset.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-cube class="h-5 w-5 shrink-0" /> BMN</a></li>
          <li><a href="{{ route('supply.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('supply.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-building-office-2 class="h-5 w-5 shrink-0" /> Perlengkapan & Rumah Tangga</a></li>
          <li><a href="{{ route('planning-legal.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('planning-legal.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-scale class="h-5 w-5 shrink-0" /> Perencanaan & Hukum</a></li>
          <li><a href="{{ route('correspondence.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('correspondence.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-envelope class="h-5 w-5 shrink-0" /> Persuratan</a></li>
          <li><a href="{{ route('archive.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('archive.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-archive-box class="h-5 w-5 shrink-0" /> Arsip</a></li>
          <li><a href="{{ route('documentation.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('documentation.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-photo class="h-5 w-5 shrink-0" /> Dokumentasi</a></li>
        </ul>

        <div class="mt-6 mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-400">Tools</div>
        <ul class="space-y-0.5 text-sm font-medium">
          <li><a href="{{ route('generator.overtime') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('generator.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-document-duplicate class="h-5 w-5 shrink-0" /> BAGASTA Generator</a></li>
          <li><a href="{{ route('document-center.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('document-center.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-folder class="h-5 w-5 shrink-0" /> Pusat Dokumen</a></li>
          <li><a href="{{ route('agenda.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('agenda.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-calendar class="h-5 w-5 shrink-0" /> Agenda</a></li>
          <li><a href="{{ route('announcement.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('announcement.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-megaphone class="h-5 w-5 shrink-0" /> Pengumuman</a></li>
          <li><a href="{{ route('helpdesk.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('helpdesk.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-lifebuoy class="h-5 w-5 shrink-0" /> Helpdesk</a></li>
        </ul>

        @canany(['system.manage_users', 'system.manage_roles', 'system.manage_permissions', 'system.view_audit_log'])
          <div class="mt-6 mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-400">Sistem</div>
          <ul class="space-y-0.5 text-sm font-medium">
            <li><a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('users.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-user-group class="h-5 w-5 shrink-0" /> Pengguna</a></li>
            <li><a href="{{ route('roles.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('roles.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-key class="h-5 w-5 shrink-0" /> Role & Permission</a></li>
            <li><a href="{{ route('audit-log.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('audit-log.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-clock class="h-5 w-5 shrink-0" /> Audit Log</a></li>
            <li><a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('settings.*') ? 'bg-surface-100 font-semibold text-primary-700' : 'text-ink-600 hover:bg-surface-100 hover:text-ink-800' }}"><x-heroicon-o-cog-6-tooth class="h-5 w-5 shrink-0" /> Pengaturan</a></li>
          </ul>
        @endcanany
      </nav>

      <div class="border-t border-border-200 px-4 py-4">
        <div class="flex items-center gap-3">
          <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">{{ strtoupper(substr(Auth::user()->username ?? 'U', 0, 2)) }}</span>
          <div class="min-w-0">
            <div class="truncate text-sm font-medium text-ink-900">{{ Auth::user()->username ?? 'Pengguna' }}</div>
            <div class="truncate text-xs text-ink-500">{{ Auth::user()->email ?? '' }}</div>
          </div>
        </div>
      </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-[240px]">
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border-200 bg-white px-4 lg:px-6">
        <div class="flex items-center gap-3 lg:hidden">
          <button type="button" class="inline-flex items-center justify-center rounded-lg p-1.5 text-ink-600 hover:bg-surface-100" @click="openSidebar = true">
            <span class="sr-only">Buka menu</span>
            <x-heroicon-o-bars-3 class="h-6 w-6" />
          </button>
          <span class="text-[15px] font-semibold text-ink-900">BAGASTA</span>
        </div>

        <div class="hidden w-full max-w-xl lg:block">
          <form action="{{ route('search.global') }}" method="GET" class="relative">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
            <input type="search" name="query" placeholder="Cari pegawai, dokumen, surat, BMN, atau menu..." class="w-full rounded-lg border border-border-200 bg-surface-100 py-2 pl-9 pr-3 text-sm text-ink-800 placeholder:text-ink-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500">
          </form>
        </div>

        <div class="flex items-center gap-2">
          <button type="button" class="relative inline-flex items-center justify-center rounded-lg p-1.5 text-ink-500 hover:bg-surface-100 hover:text-ink-800">
            <span class="sr-only">Notifikasi</span>
            <x-heroicon-o-bell class="h-5 w-5" />
            <span class="absolute right-1 top-1 inline-flex h-2 w-2 rounded-full bg-accent-500"></span>
          </button>

          <div class="relative" x-data="{ open: false }">
            <button type="button" class="flex items-center gap-2 rounded-lg p-1 hover:bg-surface-100" @click="open = !open" @click.outside="open = false">
              <span class="hidden text-right text-sm sm:block">
                <span class="block font-medium text-ink-800">{{ Auth::user()->username ?? 'Pengguna' }}</span>
                <span class="block text-xs text-ink-500">{{ Auth::user()->email ?? '' }}</span>
              </span>
              <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">{{ strtoupper(substr(Auth::user()->username ?? 'U', 0, 2)) }}</span>
            </button>

            <div
              x-show="open"
              x-transition:enter="transition duration-150"
              x-transition:enter-start="opacity-0 scale-95"
              x-transition:enter-end="opacity-100 scale-100"
              x-transition:leave="transition duration-100"
              x-transition:leave-start="opacity-100 scale-100"
              x-transition:leave-end="opacity-0 scale-95"
              class="absolute right-0 z-50 mt-2 w-56 origin-top-right rounded-xl border border-border-200 bg-white py-1 shadow-sm"
            >
              <a href="#" class="flex items-center gap-2 px-3 py-2 text-sm text-ink-700 hover:bg-surface-100">
                <x-heroicon-o-user class="h-4 w-4 text-ink-400" /> Profil
              </a>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 px-3 py-2 text-sm text-danger hover:bg-surface-100">
                  <x-heroicon-o-arrow-left-on-rectangle class="h-4 w-4" /> Keluar
                </button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <main class="flex-1">
        <div class="mx-auto w-full max-w-[1600px] px-6 py-6 lg:px-8">
          @if(isset($header))
            <div class="mb-6">{{ $header }}</div>
          @endif

          @if(isset($title) || isset($subtitle))
            <div class="mb-6">
              @if(isset($title))
                <h1 class="text-2xl font-bold text-ink-900">{{ $title }}</h1>
              @endif
              @if(isset($subtitle))
                <p class="mt-1 text-sm text-ink-500">{{ $subtitle }}</p>
              @endif
            </div>
          @endif

          @if(session('success'))
            <div class="mb-4 rounded-lg border border-success/20 bg-success/10 px-4 py-3 text-sm text-success">{{ session('success') }}</div>
          @endif

          @if(session('error'))
            <div class="mb-4 rounded-lg border border-danger/20 bg-danger/10 px-4 py-3 text-sm text-danger">{{ session('error') }}</div>
          @endif

          {{ $slot }}
        </div>
      </main>
    </div>
  </div>

  @stack('scripts')
</body>
</html>
