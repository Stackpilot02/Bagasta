<!doctype html>
<html lang="id" class="h-full bg-app-bg">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — {{ config('app.name', 'BAGASTA') }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative h-full font-sans antialiased">
  <div class="bps-tricolor-bar fixed inset-x-0 top-0 z-50 h-1.5"></div>
  <div class="grid min-h-full pt-1.5 lg:grid-cols-[minmax(380px,460px)_1fr]">
    <div class="relative hidden overflow-hidden bg-gradient-to-br from-bps-blue-700 via-bps-blue-600 to-bps-green-700 p-10 text-white lg:flex lg:flex-col lg:justify-between">
      <div class="relative z-10">
        <div class="flex items-center gap-3">
          <div class="relative flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-lg font-extrabold shadow-inner ring-1 ring-white/25 backdrop-blur-xs">
            B
            <span class="absolute -bottom-1 -right-1 flex gap-0.5 rounded-full bg-white px-1 py-0.5 shadow-xs">
              <span class="h-1.5 w-1.5 rounded-full bg-bps-blue-600"></span>
              <span class="h-1.5 w-1.5 rounded-full bg-bps-green-500"></span>
              <span class="h-1.5 w-1.5 rounded-full bg-bps-orange-500"></span>
            </span>
          </div>
          <div>
            <div class="text-xl font-extrabold tracking-tight">BAGASTA</div>
            <div class="text-sm text-bps-blue-100">Satu Portal, Semua Layanan</div>
          </div>
        </div>
      </div>

      <div class="relative z-10 max-w-sm space-y-5">
        <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/20 backdrop-blur-xs">
          <span class="h-2 w-2 rounded-full bg-bps-orange-500"></span>
          BPS Kabupaten Padang Lawas
        </div>
        <h1 class="text-2xl font-extrabold leading-tight tracking-tight">Portal Layanan Internal BPS Kabupaten Padang Lawas</h1>
        <p class="text-sm leading-relaxed text-bps-blue-100">Akses terpadu untuk kepegawaian, keuangan, kinerja, dokumen, dan layanan kantor lainnya dalam satu akun.</p>

        <div class="grid grid-cols-3 gap-2 pt-2 text-xs font-semibold">
          <div class="rounded-xl bg-bps-blue-500/30 px-3 py-2 ring-1 ring-white/15 backdrop-blur-xs">
            <span class="mb-1 block h-1.5 w-6 rounded-full bg-sky-300"></span>
            Data Induk &amp; Arsip
          </div>
          <div class="rounded-xl bg-bps-green-500/30 px-3 py-2 ring-1 ring-white/15 backdrop-blur-xs">
            <span class="mb-1 block h-1.5 w-6 rounded-full bg-emerald-300"></span>
            Anggaran &amp; Kinerja
          </div>
          <div class="rounded-xl bg-bps-orange-500/30 px-3 py-2 ring-1 ring-white/15 backdrop-blur-xs">
            <span class="mb-1 block h-1.5 w-6 rounded-full bg-orange-300"></span>
            Generator &amp; Agenda
          </div>
        </div>
      </div>

      <div class="pointer-events-none absolute inset-0 z-0">
        <div class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-bps-orange-500/20 blur-3xl"></div>
        <div class="absolute -bottom-24 right-10 h-80 w-80 rounded-full bg-bps-green-500/25 blur-3xl"></div>
        <div class="absolute -left-24 top-1/2 h-[560px] w-[560px] -translate-y-1/2 rounded-full border border-white/10"></div>
        <div class="absolute -left-12 top-1/2 h-[400px] w-[400px] -translate-y-1/2 rounded-full border border-white/10"></div>
        <div class="absolute left-12 top-1/2 h-[220px] w-[220px] -translate-y-1/2 rounded-full border border-white/10"></div>
      </div>
    </div>

    <div class="flex min-h-full items-center justify-center px-5 py-10">
      <div class="w-full max-w-[396px]">
        <div class="overflow-hidden rounded-2xl border border-border-200/90 bg-white shadow-md shadow-bps-blue-600/5">
          <div class="bps-tricolor-bar h-1.5 w-full"></div>
          <div class="p-6 sm:p-8">
            <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-bps-blue-50 via-bps-green-50 to-bps-orange-50 ring-1 ring-bps-blue-500/15">
              <span class="text-base font-extrabold text-bps-blue-600">B</span>
            </div>
            <h2 class="text-center text-xl font-extrabold text-ink-900">Masuk ke BAGASTA</h2>
            <p class="mt-1 text-center text-sm text-ink-500">Gunakan akun pegawai untuk mengakses portal.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
              @csrf

              <div>
                <label for="username" class="mb-1.5 block text-sm font-medium text-ink-700">Username</label>
                <input
                  id="username"
                  type="text"
                  name="username"
                  value="{{ old('username') }}"
                  required
                  autofocus
                  autocomplete="username"
                  class="block h-10 w-full rounded-xl border border-border-300 bg-white px-3.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                  placeholder="Masukkan username"
                />
                @error('username')
                  <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                @enderror
              </div>

              <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-ink-700">Password</label>
                <input
                  id="password"
                  type="password"
                  name="password"
                  required
                  autocomplete="current-password"
                  class="block h-10 w-full rounded-xl border border-border-300 bg-white px-3.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
                  placeholder="Masukkan password"
                />
                @error('password')
                  <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                @enderror
              </div>

              <button
                type="submit"
                class="inline-flex h-10 w-full items-center justify-center rounded-xl bg-gradient-to-r from-bps-blue-600 via-bps-blue-500 to-bps-green-600 px-4 text-sm font-semibold text-white shadow-sm shadow-bps-blue-500/25 transition-all hover:from-bps-blue-700 hover:to-bps-green-700 focus:outline-none focus:ring-2 focus:ring-bps-blue-500 focus:ring-offset-2"
              >
                Masuk
              </button>
            </form>
          </div>
        </div>

        <p class="mt-6 text-center text-xs text-ink-400">&copy; {{ date('Y') }} BAGASTA &middot; BPS Kabupaten Padang Lawas</p>
      </div>
    </div>
  </div>
</body>
</html>
