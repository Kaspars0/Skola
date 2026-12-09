<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            <div class="flex items-center gap-7">
                <a href="{{ route('grades.index') }}" class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M3 10.5 12 5l9 5.5-9 5.5-9-5.5Z" stroke-linejoin="round"/>
                            <path d="M6.5 12.5v4.5c3.2 2.2 7.8 2.2 11 0v-4.5M21 10.5V16" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="hidden text-sm font-bold text-slate-900 sm:block">Skola</span>
                </a>
                <div class="hidden items-center gap-1 sm:flex">
                    <a href="{{ route('grades.index') }}" class="nav-link-modern {{ request()->routeIs('grades.*') ? 'nav-link-active' : '' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5m0 14h16M8 15l3-3 3 2 4-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Atzīmes
                    </a>
                    <a href="{{ route('schedule.index') }}" class="nav-link-modern {{ request()->routeIs('schedule.*') ? 'nav-link-active' : '' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18" stroke-linecap="round"/></svg>
                        Stundu saraksts
                    </a>
                    @if (Auth::user()->isTeacher() || Auth::user()->isAdmin())
                        <a href="{{ route('attendance.index') }}" class="nav-link-modern {{ request()->routeIs('attendance.*') ? 'nav-link-active' : '' }}">
                            Apmeklējums
                        </a>
                    @endif
                    @if (Auth::user()->isAdmin())
                        <a href="{{ route('filament.admin.pages.dashboard') }}" class="nav-link-modern">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Administrēšana
                        </a>
                    @endif
                </div>
            </div>
            <div class="hidden sm:flex">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="flex items-center gap-3 rounded-xl px-2 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-900 text-xs font-bold text-white">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profils') }}</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Iziet') }}</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-slate-100 px-4 pb-4 sm:hidden">
        <div class="space-y-1 pt-3">
            <a href="{{ route('grades.index') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('grades.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600' }}">Atzīmes</a>
            <a href="{{ route('schedule.index') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('schedule.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600' }}">Stundu saraksts</a>
            @if (Auth::user()->isTeacher() || Auth::user()->isAdmin())
                <a href="{{ route('attendance.index') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('attendance.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600' }}">Apmeklējums</a>
            @endif
            @if (Auth::user()->isAdmin())
                <a href="{{ route('filament.admin.pages.dashboard') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600">Administrēšana</a>
            @endif
        </div>
        <div class="mt-3 border-t border-slate-100 pt-3">
            <div class="px-4">
                <div class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</div>
                <div class="text-xs text-slate-500">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-2 space-y-1">
                <a href="{{ route('profile.edit') }}" class="block rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Profils</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full rounded-xl px-4 py-2 text-left text-sm font-semibold text-slate-600 hover:bg-slate-50">Iziet</button>
                </form>
            </div>
        </div>
    </div>
</nav>
