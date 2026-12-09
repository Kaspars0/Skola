<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 pt-8 sm:px-6 lg:px-8">
        <div class="mb-7">
            <p class="muted-label mb-2">Akadēmiskā informācija</p>
            <h1 class="page-heading">Manas atzīmes</h1>
        </div>
        @php
            $average = $grades->count() ? round($grades->avg('value'), 2) : null;
            $best = $grades->max('value');
        @endphp
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="surface-card p-5"><p class="muted-label">Vidējā atzīme</p><p class="mt-2 text-3xl font-bold text-slate-950">{{ $average ?? '—' }}</p></div>
            <div class="surface-card p-5"><p class="muted-label">Atzīmju skaits</p><p class="mt-2 text-3xl font-bold text-slate-950">{{ $grades->count() }}</p></div>
            <div class="surface-card p-5"><p class="muted-label">Augstākā atzīme</p><p class="mt-2 text-3xl font-bold text-emerald-600">{{ $best ?? '—' }}</p></div>
        </div>
        <section class="surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-400">
                        <tr><th class="px-6 py-3">Priekšmets</th><th class="px-6 py-3">Datums</th><th class="px-6 py-3 text-right">Atzīme</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($grades as $g)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-6 py-4 text-sm font-semibold text-slate-800">{{ $g->teaching->subject->name }}</td>
                                <td class="px-6 py-4 text-sm text-slate-500">{{ $g->graded_on->format('d.m.Y') }}</td>
                                <td class="px-6 py-4 text-right">
                                    <span class="inline-grid h-9 w-9 place-items-center rounded-lg {{ $g->value >= 7 ? 'bg-emerald-50 text-emerald-700' : ($g->value <= 4 ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-700') }} text-sm font-bold">{{ $g->value }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-6 py-12 text-center text-sm text-slate-400">Atzīmes vēl nav pievienotas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
