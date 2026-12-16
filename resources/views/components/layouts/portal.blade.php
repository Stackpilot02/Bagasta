<!doctype html>
<html lang="id" class="h-full bg-app-bg scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? config('app.name', 'BAGASTA') }}</title>
  <link rel="icon" type="image/png" href="{{ asset('images/brand/bagasta-icon.png') }}?v=2">
  <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  @livewireStyles
  @stack('styles')
</head>
<body class="h-full font-sans text-ink-800 antialiased">
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[9999] focus:rounded-lg focus:bg-primary-700 focus:px-4 focus:py-2 focus:text-sm focus:text-white focus:outline-none">Loncat ke konten</a>
  <div class="bps-tricolor-bar fixed inset-x-0 top-0 z-[60] h-1"></div>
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
      class="fixed inset-y-0 left-0 z-50 flex w-[252px] flex-col border-r border-border-200/80 bg-white/95 backdrop-blur-md transition-transform duration-200 ease-out lg:translate-x-0"
    >
      <div class="flex h-16 items-center justify-between border-b border-border-200/80 px-5 pt-1">
        <div class="flex items-center gap-3 min-w-0">
          <img src="{{ asset('images/brand/bagasta-icon.png') }}?v=2" alt="" width="40" height="40" class="h-10 w-10 shrink-0 object-contain" />
          <div class="min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="truncate text-[15px] font-bold tracking-tight text-ink-900">BAGASTA</span>
              <span class="inline-flex items-center gap-0.5" aria-hidden="true">
                <span class="h-1.5 w-1.5 rounded-full bg-bps-blue-500"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-bps-green-500"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-bps-orange-500"></span>
              </span>
            </div>
            <div class="truncate text-[11px] font-medium text-ink-500">Satu Portal, Semua Layanan</div>
          </div>
        </div>
      </div>

      <nav class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="space-y-1 text-sm font-medium">
          <li>
            <a href="{{ route('dashboard') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-bps-blue-50 to-bps-green-50/50 font-semibold text-bps-blue-700 ring-1 ring-bps-blue-500/20 shadow-xs' : 'text-ink-600 hover:bg-bps-blue-50/60 hover:text-bps-blue-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('dashboard') ? 'bg-bps-blue-600 text-white shadow-xs' : 'bg-bps-blue-50 text-bps-blue-600 group-hover:bg-bps-blue-100' }}">
                <x-heroicon-o-home class="h-4 w-4 shrink-0" />
              </span>
              Dashboard
            </a>
          </li>
        </ul>

        <div class="mt-6 mb-2 flex items-center gap-2 px-3 text-[10px] font-bold uppercase tracking-widest text-bps-blue-600">
          <span class="h-1.5 w-1.5 rounded-full bg-bps-blue-500"></span>
          Layanan
        </div>
        <ul class="space-y-1 text-sm font-medium">
          @canany(['pegawai.view', 'pegawai.manage'])
          <li>
            <a href="{{ route('employee.directory') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('employee.*') ? 'bg-bps-blue-50 font-semibold text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-bps-blue-50/50 hover:text-bps-blue-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('employee.*') ? 'bg-bps-blue-600 text-white' : 'bg-bps-blue-50 text-bps-blue-600 group-hover:bg-bps-blue-100' }}">
                <x-heroicon-o-users class="h-4 w-4 shrink-0" />
              </span>
              Kepegawaian
            </a>
          </li>
          @endcanany
          @can('keuangan.view')
          <li>
            <a href="{{ route('finance.dashboard') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('finance.*') ? 'bg-bps-green-50 font-semibold text-bps-green-700 ring-1 ring-bps-green-500/20' : 'text-ink-600 hover:bg-bps-green-50/60 hover:text-bps-green-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('finance.*') ? 'bg-bps-green-600 text-white' : 'bg-bps-green-50 text-bps-green-600 group-hover:bg-bps-green-100' }}">
                <x-heroicon-o-banknotes class="h-4 w-4 shrink-0" />
              </span>
              Keuangan
            </a>
          </li>
          @endcan
          @canany(['kinerja.view_own', 'kinerja.view_all'])
          <li>
            <a href="{{ route('performance.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('performance.*') ? 'bg-bps-green-50 font-semibold text-bps-green-700 ring-1 ring-bps-green-500/20' : 'text-ink-600 hover:bg-bps-green-50/60 hover:text-bps-green-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('performance.*') ? 'bg-bps-green-600 text-white' : 'bg-bps-green-50 text-bps-green-600 group-hover:bg-bps-green-100' }}">
                <x-heroicon-o-chart-bar class="h-4 w-4 shrink-0" />
              </span>
              Kinerja Pegawai
            </a>
          </li>
          @endcanany
          @can('bmn.view')
          <li>
            <a href="{{ route('asset.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('asset.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('asset.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-cube class="h-4 w-4 shrink-0" />
              </span>
              BMN
            </a>
          </li>
          @endcan
          @can('perlengkapan.view')
          <li>
            <a href="{{ route('supply.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('supply.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('supply.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-building-office-2 class="h-4 w-4 shrink-0" />
              </span>
              Perlengkapan & Rumah Tangga
            </a>
          </li>
          @endcan
          @can('perencanaan_hukum.view')
          <li>
            <a href="{{ route('planning-legal.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('planning-legal.*') ? 'bg-bps-green-50 font-semibold text-bps-green-700 ring-1 ring-bps-green-500/20' : 'text-ink-600 hover:bg-bps-green-50/60 hover:text-bps-green-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('planning-legal.*') ? 'bg-bps-green-600 text-white' : 'bg-bps-green-50 text-bps-green-600 group-hover:bg-bps-green-100' }}">
                <x-heroicon-o-scale class="h-4 w-4 shrink-0" />
              </span>
              Perencanaan & Hukum
            </a>
          </li>
          @endcan
          @canany(['persuratan.view', 'persuratan.manage'])
          <li>
            <a href="{{ route('correspondence.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('correspondence.*') ? 'bg-bps-blue-50 font-semibold text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-bps-blue-50/50 hover:text-bps-blue-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('correspondence.*') ? 'bg-bps-blue-600 text-white' : 'bg-bps-blue-50 text-bps-blue-600 group-hover:bg-bps-blue-100' }}">
                <x-heroicon-o-envelope class="h-4 w-4 shrink-0" />
              </span>
              Persuratan
            </a>
          </li>
          @endcanany
          @can('arsip.view')
          <li>
            <a href="{{ route('archive.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('archive.*') ? 'bg-bps-blue-50 font-semibold text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-bps-blue-50/50 hover:text-bps-blue-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('archive.*') ? 'bg-bps-blue-600 text-white' : 'bg-bps-blue-50 text-bps-blue-600 group-hover:bg-bps-blue-100' }}">
                <x-heroicon-o-archive-box class="h-4 w-4 shrink-0" />
              </span>
              Arsip
            </a>
          </li>
          @endcan
          @can('dokumentasi.view')
          <li>
            <a href="{{ route('documentation.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('documentation.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('documentation.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-photo class="h-4 w-4 shrink-0" />
              </span>
              Dokumentasi
            </a>
          </li>
          @endcan
        </ul>

        <div class="mt-6 mb-2 flex items-center gap-2 px-3 text-[10px] font-bold uppercase tracking-widest text-bps-orange-600">
          <span class="h-1.5 w-1.5 rounded-full bg-bps-orange-500"></span>
          Tools
        </div>
        <ul class="space-y-1 text-sm font-medium">
          @canany(['generator.use', 'generator.manage'])
          <li>
            <a href="{{ route('generator.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('generator.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('generator.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-document-duplicate class="h-4 w-4 shrink-0" />
              </span>
              BAGASTA Generator
            </a>
          </li>
          @endcanany
          @canany(['generator.use', 'generator.manage'])
          <li>
            <a href="{{ route('document-center.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('document-center.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('document-center.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-folder class="h-4 w-4 shrink-0" />
              </span>
              Pusat Dokumen
            </a>
          </li>
          @endcanany
          @can('agenda.view')
          <li>
            <a href="{{ route('agenda.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('agenda.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('agenda.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-calendar class="h-4 w-4 shrink-0" />
              </span>
              Agenda
            </a>
          </li>
          @endcan
          @can('pengumuman.view')
          <li>
            <a href="{{ route('announcement.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('announcement.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('announcement.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                <x-heroicon-o-megaphone class="h-4 w-4 shrink-0" />
              </span>
              Pengumuman
            </a>
          </li>
          @endcan
          @can('helpdesk.view')
          <li>
            <a href="{{ route('helpdesk.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('helpdesk.*') ? 'bg-bps-green-50 font-semibold text-bps-green-700 ring-1 ring-bps-green-500/20' : 'text-ink-600 hover:bg-bps-green-50/60 hover:text-bps-green-700' }}">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('helpdesk.*') ? 'bg-bps-green-600 text-white' : 'bg-bps-green-50 text-bps-green-600 group-hover:bg-bps-green-100' }}">
                <x-heroicon-o-lifebuoy class="h-4 w-4 shrink-0" />
              </span>
              Helpdesk
            </a>
          </li>
          @endcan
        </ul>

        @canany(['system.manage_users', 'system.manage_roles', 'system.manage_permissions', 'system.view_audit_log'])
          <div class="mt-6 mb-2 flex items-center gap-2 px-3 text-[10px] font-bold uppercase tracking-widest text-bps-green-600">
            <span class="h-1.5 w-1.5 rounded-full bg-bps-green-500"></span>
            Sistem
          </div>
          <ul class="space-y-1 text-sm font-medium">
            <li>
              <a href="{{ route('users.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('users.*') ? 'bg-bps-blue-50 font-semibold text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-bps-blue-50/50 hover:text-bps-blue-700' }}">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('users.*') ? 'bg-bps-blue-600 text-white' : 'bg-bps-blue-50 text-bps-blue-600 group-hover:bg-bps-blue-100' }}">
                  <x-heroicon-o-user-group class="h-4 w-4 shrink-0" />
                </span>
                Pengguna
              </a>
            </li>
            <li>
              <a href="{{ route('roles.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('roles.*') ? 'bg-bps-blue-50 font-semibold text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-bps-blue-50/50 hover:text-bps-blue-700' }}">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('roles.*') ? 'bg-bps-blue-600 text-white' : 'bg-bps-blue-50 text-bps-blue-600 group-hover:bg-bps-blue-100' }}">
                  <x-heroicon-o-key class="h-4 w-4 shrink-0" />
                </span>
                Role & Permission
              </a>
            </li>
            <li>
              <a href="{{ route('audit-log.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('audit-log.*') ? 'bg-bps-orange-50 font-semibold text-bps-orange-700 ring-1 ring-bps-orange-500/20' : 'text-ink-600 hover:bg-bps-orange-50/60 hover:text-bps-orange-700' }}">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('audit-log.*') ? 'bg-bps-orange-600 text-white' : 'bg-bps-orange-50 text-bps-orange-600 group-hover:bg-bps-orange-100' }}">
                  <x-heroicon-o-clock class="h-4 w-4 shrink-0" />
                </span>
                Audit Log
              </a>
            </li>
            <li>
              <a href="{{ route('settings.index') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2 transition-all duration-150 {{ request()->routeIs('settings.*') ? 'bg-bps-green-50 font-semibold text-bps-green-700 ring-1 ring-bps-green-500/20' : 'text-ink-600 hover:bg-bps-green-50/60 hover:text-bps-green-700' }}">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ request()->routeIs('settings.*') ? 'bg-bps-green-600 text-white' : 'bg-bps-green-50 text-bps-green-600 group-hover:bg-bps-green-100' }}">
                  <x-heroicon-o-cog-6-tooth class="h-4 w-4 shrink-0" />
                </span>
                Pengaturan
              </a>
            </li>
          </ul>
        @endcanany
      </nav>

      <div class="border-t border-border-200/80 bg-gradient-to-r from-bps-blue-50/60 via-bps-green-50/40 to-bps-orange-50/40 px-4 py-3.5">
        <div class="flex items-center gap-3">
          <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-bps-blue-600 to-bps-green-600 text-xs font-bold text-white shadow-xs">{{ strtoupper(substr(Auth::user()->username ?? 'U', 0, 2)) }}</span>
          <div class="min-w-0">
            <div class="truncate text-sm font-semibold text-ink-900">{{ Auth::user()->username ?? 'Pengguna' }}</div>
            <div class="truncate text-xs text-ink-500">{{ Auth::user()->email ?? 'BPS Kab. Padang Lawas' }}</div>
          </div>
        </div>
      </div>
    </aside>

    <div class="flex min-h-screen flex-col pt-1 lg:pl-[252px]">
      <header class="sticky top-1 z-30 flex h-16 items-center justify-between border-b border-border-200/80 bg-white/85 px-4 backdrop-blur-md lg:px-6">
        <div class="flex items-center gap-3 lg:hidden">
          <button type="button" class="inline-flex items-center justify-center rounded-xl p-1.5 text-ink-600 hover:bg-bps-blue-50 hover:text-bps-blue-700" @click="openSidebar = true">
            <span class="sr-only">Buka menu</span>
            <x-heroicon-o-bars-3 class="h-6 w-6" />
          </button>
          <span class="flex items-center gap-2">
            <img src="{{ asset('images/brand/bagasta-icon.png') }}?v=2" alt="" width="28" height="28" class="h-7 w-7 object-contain" />
            <span class="text-[15px] font-bold text-ink-900">BAGASTA</span>
          </span>
        </div>

        <div class="hidden w-full max-w-xl lg:block">
          <form action="{{ route('search.global') }}" method="GET" class="relative">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-bps-blue-500" />
            <input type="search" name="query" placeholder="Cari pegawai, dokumen, surat, BMN, atau menu..." class="w-full rounded-xl border border-border-200 bg-surface-100/80 py-2 pl-10 pr-3 text-sm text-ink-800 placeholder:text-ink-400 transition-colors focus:border-bps-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20">
          </form>
        </div>

        <div class="flex items-center gap-2.5">
          <span class="hidden items-center gap-1.5 rounded-full border border-bps-green-500/20 bg-bps-green-50 px-3 py-1 text-xs font-semibold text-bps-green-700 md:inline-flex">
            <span class="h-2 w-2 rounded-full bg-bps-green-500"></span>
            BPS Padang Lawas
          </span>

          <button type="button" class="relative inline-flex items-center justify-center rounded-xl bg-bps-orange-50/70 p-2 text-bps-orange-600 transition-colors hover:bg-bps-orange-100 hover:text-bps-orange-700">
            <span class="sr-only">Notifikasi</span>
            <x-heroicon-o-bell class="h-5 w-5" />
            <span class="absolute right-1.5 top-1.5 inline-flex h-2 w-2 rounded-full bg-bps-orange-500 ring-2 ring-white"></span>
          </button>

          <div class="relative" x-data="{ open: false }">
            <button type="button" class="flex items-center gap-2.5 rounded-xl p-1.5 transition-colors hover:bg-surface-100" @click="open = !open" @click.outside="open = false">
              <span class="hidden text-right text-sm sm:block">
                <span class="block font-semibold text-ink-800">{{ Auth::user()->username ?? 'Pengguna' }}</span>
                <span class="block text-xs text-ink-500">{{ Auth::user()->email ?? '' }}</span>
              </span>
              <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-bps-blue-600 to-bps-green-600 text-sm font-bold text-white shadow-xs">{{ strtoupper(substr(Auth::user()->username ?? 'U', 0, 2)) }}</span>
            </button>

            <div
              x-show="open"
              x-transition:enter="transition duration-150"
              x-transition:enter-start="opacity-0 scale-95"
              x-transition:enter-end="opacity-100 scale-100"
              x-transition:leave="transition duration-100"
              x-transition:leave-start="opacity-100 scale-100"
              x-transition:leave-end="opacity-0 scale-95"
              class="absolute right-0 z-50 mt-2 w-56 origin-top-right overflow-hidden rounded-2xl border border-border-200 bg-white py-1 shadow-lg"
            >
              <div class="bps-tricolor-bar h-1 w-full"></div>
              <span class="flex items-center gap-2 px-3.5 py-2.5 text-sm text-ink-500" aria-disabled="true">
                <x-heroicon-o-user class="h-4 w-4 text-bps-blue-500" /> Profil
              </span>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 px-3.5 py-2.5 text-sm font-medium text-danger hover:bg-red-50">
                  <x-heroicon-o-arrow-left-on-rectangle class="h-4 w-4" /> Keluar
                </button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-[1600px] px-6 py-6 lg:px-8">
          @if(isset($header))
            <div class="mb-6">{{ $header }}</div>
          @endif

          @if(isset($title) || isset($subtitle))
            <div class="mb-6 flex items-start gap-3.5">
              <div class="mt-1 flex flex-col gap-1" aria-hidden="true">
                <span class="h-2.5 w-1.5 rounded-full bg-bps-blue-600"></span>
                <span class="h-2.5 w-1.5 rounded-full bg-bps-green-500"></span>
                <span class="h-2.5 w-1.5 rounded-full bg-bps-orange-500"></span>
              </div>
              <div>
                @if(isset($title))
                  <h1 class="text-2xl font-extrabold tracking-tight text-ink-900">{{ $title }}</h1>
                @endif
                @if(isset($subtitle))
                  <p class="mt-1 text-sm text-ink-500">{{ $subtitle }}</p>
                @endif
              </div>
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

  <x-portal.file-preview-modal />

  @livewireScripts
  @stack('scripts')
</body>
</html>
