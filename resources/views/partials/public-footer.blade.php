<footer class="border-t border-ink-200 bg-ink-50">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:px-8">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-white">
                    <x-ui.icon name="recycle" class="h-5 w-5" />
                </span>
                <span class="text-base font-bold tracking-tight text-ink-900">RecycleMate</span>
            </div>
            <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink-500">
                Platform pengelolaan sampah untuk warga, mitra bank sampah, dan pengelola lingkungan. Catat, setor, dan lihat dampaknya.
            </p>
        </div>

        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-400">Jelajahi</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('guide.index') }}" class="text-ink-600 transition hover:text-brand-700">Panduan pemilahan</a></li>
                <li><a href="{{ route('partners.index') }}" class="text-ink-600 transition hover:text-brand-700">Mitra bank sampah</a></li>
                <li><a href="{{ route('home') }}#cara-kerja" class="text-ink-600 transition hover:text-brand-700">Cara kerja</a></li>
            </ul>
        </div>

        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-400">Mulai</p>
            <ul class="mt-3 space-y-2 text-sm">
                @auth
                    <li><a href="{{ route(auth()->user()->homeRouteName()) }}" class="text-ink-600 transition hover:text-brand-700">Dashboard</a></li>
                    <li><a href="{{ route('profile.edit') }}" class="text-ink-600 transition hover:text-brand-700">Profil & keamanan</a></li>
                @else
                    <li><a href="{{ route('register') }}" class="text-ink-600 transition hover:text-brand-700">Buat akun warga</a></li>
                    <li><a href="{{ route('login') }}" class="text-ink-600 transition hover:text-brand-700">Masuk</a></li>
                @endauth
            </ul>
        </div>
    </div>

    <div class="border-t border-ink-200">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-ink-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>© {{ date('Y') }} RecycleMate. Dibangun untuk mengurangi sampah ke TPA.</p>
            <p>Dibuat dengan Laravel, Blade, dan Tailwind CSS.</p>
        </div>
    </div>
</footer>
