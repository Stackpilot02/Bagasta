<!doctype html>
<html lang="id" class="h-full bg-white">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — {{ config('app.name', 'BAGASTA') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative h-full font-sans antialiased">
  <div class="grid min-h-full lg:grid-cols-[320px_1fr]">
    <div class="relative hidden overflow-hidden bg-primary-700 text-white lg:flex lg:flex-col lg:justify-between p-10">
      <div class="relative z-10">
        <div class="flex items-center gap-3">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-lg font-bold">B</div>
          <div>
            <div class="text-xl font-bold tracking-tight">BAGASTA</div>
            <div class="text-sm text-primary-100">Satu Portal, Semua Layanan</div>
          </div>
        </div>
      </div>

      <div class="relative z-10 max-w-sm">
        <h1 class="text-2xl font-bold leading-tight">Portal Layanan Internal BPS Kabupaten Padang Lawas</h1>
        <p class="mt-3 text-sm text-primary-100">Akses terpadu untuk kepegawaian, keuangan, kinerja, dokumen, dan layanan kantor lainnya dalam satu akun.</p>
      </div>

      <div class="pointer-events-none absolute inset-0 z-0">
        <div class="absolute -left-20 top-1/2 h-[520px] w-[520px] -translate-y-1/2 rounded-full border border-white/10"></div>
        <div class="absolute -left-10 top-1/2 h-[360px] w-[360px] -translate-y-1/2 rounded-full border border-white/10"></div>
        <div class="absolute left-10 top-1/2 h-[200px] w-[200px] -translate-y-1/2 rounded-full border border-white/10"></div>
      </div>
    </div>

    <div class="flex min-h-full items-center justify-center px-5 py-10">
      <div class="w-full max-w-[380px]">
        <div class="mb-8 lg:hidden">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-700 text-sm font-bold text-white">B</div>
            <div>
              <div class="text-[17px] font-bold text-ink-900">BAGASTA</div>
              <div class="text-xs text-ink-500">Satu Portal, Semua Layanan</div>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-border-200 bg-white p-6 shadow-sm sm:p-8">
          <h2 class="text-xl font-bold text-ink-900">Masuk ke BAGASTA</h2>
          <p class="mt-1 text-sm text-ink-500">Gunakan akun pegawai untuk mengakses portal.</p>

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
                class="block h-10 w-full rounded-lg border border-border-300 bg-white px-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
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
                class="block h-10 w-full rounded-lg border border-border-300 bg-white px-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                placeholder="Masukkan password"
              />
              @error('password')
                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
              @enderror
            </div>

            <button
              type="submit"
              class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white shadow-sm hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2"
            >
              Masuk
            </button>
          </form>
        </div>

        <p class="mt-6 text-center text-xs text-ink-400">&copy; {{ date('Y') }} BAGASTA &middot; BPS Kabupaten Padang Lawas</p>
      </div>
    </div>
  </div>
</body>
</html>
