<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="muted-label mb-2">Skolas žurnāls</p>
                <h1 class="page-heading">Atzīmju pārvaldība</h1>
                <p class="mt-2 text-sm text-slate-500">Izvēlies klasi un priekšmetu, lai pievienotu atzīmes.</p>
            </div>
            <form method="GET" class="w-full sm:w-80">
                <label for="teaching" class="mb-2 block text-xs font-semibold text-slate-500">Klase un priekšmets</label>
                <select id="teaching" name="teaching" onchange="this.form.submit()" class="field">
                    <option value="">Izvēlieties...</option>
                    @foreach ($teachings as $t)
                        <option value="{{ $t->id }}" @selected($teaching?->id === $t->id)>
                            {{ $t->schoolClass->name }} · {{ $t->subject->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
        @if (session('status')) <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('status') }}</div> @endif
        @if ($errors->any()) <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ $errors->first() }}</div> @endif
        @if ($teaching)
            <section class="surface-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ $teaching->schoolClass->name }} · {{ $teaching->subject->name }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $students->count() }} skolēni</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left">
                        <thead class="bg-slate-50/70">
                            <tr class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                <th class="px-6 py-3">Skolēns</th><th class="px-6 py-3">Atzīmes</th><th class="px-6 py-3">Jauna atzīme</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($students as $s)
                            <tr class="group transition hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{ strtoupper(substr($s->first_name, 0, 1) . substr($s->last_name, 0, 1)) }}</span>
                                        <span class="text-sm font-semibold text-slate-800">{{ $s->last_name }} {{ $s->first_name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex min-h-8 items-center gap-1.5">
                                        @forelse ($s->grades as $g)
                                            <span title="{{ $g->graded_on->format('d.m.Y') }}" class="grid h-8 w-8 place-items-center rounded-lg {{ $g->value >= 7 ? 'bg-emerald-50 text-emerald-700' : ($g->value <= 4 ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-700') }} text-sm font-bold">{{ $g->value }}</span>
                                        @empty
                                            <span class="text-sm text-slate-400">Nav atzīmju</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <form method="POST" action="{{ route('grades.store') }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="uuid" value="{{ Str::uuid() }}">
                                        <input type="hidden" name="student_id" value="{{ $s->id }}">
                                        <input type="hidden" name="teaching_id" value="{{ $teaching->id }}">
                                        <input type="hidden" name="type" value="current">
                                        <input type="hidden" name="graded_on" value="{{ now()->toDateString() }}">
                                        <input type="number" name="value" min="1" max="10" required placeholder="1–10" class="field w-20 text-center">
                                        <button class="primary-button px-3">Pievienot</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <div class="surface-card grid min-h-72 place-items-center px-6 text-center">
                <div>
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 19V5m0 14h16M8 15l3-3 3 2 4-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <p class="mt-4 font-bold text-slate-800">Sāc, izvēloties priekšmetu</p>
                    <p class="mt-1 text-sm text-slate-500">Atzīmju žurnāls parādīsies šeit.</p>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
