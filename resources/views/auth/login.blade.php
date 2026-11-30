<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — CargoTrace Global</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4 relative overflow-hidden">
<div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-cyan-900/30 via-slate-950 to-slate-950 pointer-events-none"></div>

<div class="relative w-full max-w-md space-y-6">
    <div class="text-center">
        <div class="inline-flex items-center gap-3 text-white font-extrabold text-2xl">
            <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-400 to-blue-600 flex items-center justify-center shadow-lg shadow-cyan-500/25">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </span>
            CargoTrace
        </div>
        <p class="text-xs font-semibold uppercase tracking-widest text-cyan-400 mt-1">Platform Visibilitas Pengiriman Global</p>
        <p class="text-sm text-slate-400 mt-2">Silakan masuk untuk mengakses pusat kendali pengiriman seluruh dunia</p>
    </div>

    <div class="rounded-2xl bg-slate-900/95 border border-slate-800 p-6 sm:p-8 shadow-2xl space-y-6">
        @if($errors->any())
            <div class="rounded-xl bg-rose-500/10 border border-rose-500/30 p-3 text-xs text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@cargotrace.local" class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Kata Sandi</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-400">
                <input type="checkbox" name="remember" class="rounded border-slate-700 bg-slate-950 text-cyan-500">
                Ingat sesi saya
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-blue-500 hover:from-cyan-300 hover:to-blue-400 text-slate-950 font-bold text-sm transition cursor-pointer">
                Login
            </button>
        </form>

        <div class="border-t border-slate-800 pt-5 space-y-2.5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 text-center">Masuk Cepat Berdasarkan Role (Demo)</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach(['admin' => 'Admin', 'operator' => 'Operator', 'customer' => 'Pelanggan'] as $role => $label)
                    <form method="POST" action="{{ route('demo.login') }}">
                        @csrf
                        <input type="hidden" name="role" value="{{ $role }}">
                        <button type="submit" class="w-full py-2 px-2 rounded-lg bg-slate-800 hover:bg-cyan-500/20 hover:text-cyan-300 border border-slate-700 text-xs font-semibold transition cursor-pointer">
                            {{ $label }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
            <span>Belum punya akun? <a href="{{ route('register') }}" class="text-cyan-400 hover:underline font-semibold">Daftar Pelanggan</a></span>
            <a href="{{ route('public.track') }}" class="text-slate-300 hover:text-cyan-300 underline">Lacak Resi Publik</a>
        </div>
    </div>
</div>
</body>
</html>
