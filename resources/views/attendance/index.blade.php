<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        <div class="mb-7">
            <p class="muted-label mb-2">Skolas žurnāls</p>
            <h1 class="page-heading">Apmeklējums</h1>
            <p class="mt-2 text-sm text-slate-500">Atzīmē skolēnus kā klātesošus vai kavētājus konkrētajā stundā.</p>
        </div>

        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($isSuperadmin)
            <form method="GET" action="{{ route('attendance.index') }}" class="surface-card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-end">
                <div class="w-full sm:max-w-md">
                    <label for="school" class="mb-2 block text-xs font-semibold text-slate-500">Aktīvā skola</label>
                    <select id="school" name="school" required class="field" onchange="this.form.submit()">
                        <option value="">Izvēlies skolu...</option>
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected($selectedSchoolId === $school->id)>{{ $school->name }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript>
                    <button type="submit" class="primary-button">Atvērt skolu</button>
                </noscript>
            </form>
        @endif

        @if ($requiresSchoolSelection)
            <div class="surface-card grid min-h-64 place-items-center px-6 text-center">
                <div>
                    <p class="font-bold text-slate-800">Vispirms izvēlies skolu</p>
                    <p class="mt-1 text-sm text-slate-500">Apmeklējumu var pārvaldīt tikai vienā skolā vienlaikus.</p>
                </div>
            </div>
        @else
            <form method="GET" action="{{ route('attendance.index') }}" class="surface-card mb-6 grid gap-4 p-5 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end">
                <div>
                    <label for="lesson_id" class="mb-2 block text-xs font-semibold text-slate-500">Klase, priekšmets un stunda</label>
                    <select id="lesson_id" name="lesson_id" required class="field">
                        <option value="">Izvēlies stundu...</option>
                        @foreach ($lessons as $lessonOption)
                            <option value="{{ $lessonOption->id }}" @selected($lesson?->id === $lessonOption->id)>
                                {{ $lessonOption->teaching->schoolClass->name }} · {{ $lessonOption->teaching->subject->name }} · {{ ['Pirmdiena', 'Otrdiena', 'Trešdiena', 'Ceturtdiena', 'Piektdiena'][$lessonOption->weekday - 1] }} {{ $lessonOption->lesson_no }}. stunda
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date" class="mb-2 block text-xs font-semibold text-slate-500">Datums</label>
                    <input id="date" name="date" type="date" value="{{ $date }}" max="{{ today()->toDateString() }}" required class="field">
                </div>
                <button type="submit" class="primary-button">Atvērt žurnālu</button>
            </form>

            @if ($lesson)
                <section class="surface-card overflow-hidden">
                <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            {{ $lesson->teaching->schoolClass->name }} · {{ $lesson->teaching->subject->name }}
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $lesson->lesson_no }}. stunda · {{ \Illuminate\Support\Carbon::parse($date)->format('d.m.Y') }} · {{ $students->count() }} skolēni
                        </p>
                    </div>
                    @php
                        $absentCount = $students->filter(fn ($student) => $student->absences->isNotEmpty())->count();
                    @endphp
                    <span class="w-fit rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">
                        {{ $absentCount }} kavē
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left">
                        <thead class="bg-slate-50/70">
                            <tr class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                <th class="px-6 py-3">Skolēns</th>
                                <th class="px-6 py-3">Statuss</th>
                                <th class="px-6 py-3">Atzīmēt</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($students as $student)
                                @php($absence = $student->absences->first())
                                <tr class="transition hover:bg-slate-50/60">
                                    <td class="px-6 py-4">
                                        <span class="text-sm font-semibold text-slate-800">{{ $student->last_name }} {{ $student->first_name }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($absence)
                                            <span class="inline-flex rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">Kavē</span>
                                            <span class="ml-1 text-xs text-slate-500">
                                                @switch($absence->type)
                                                    @case('sick') Slimība @break
                                                    @case('excused') Attaisnots @break
                                                    @default Neattaisnots
                                                @endswitch
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Klāt</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($absence)
                                            <form method="POST" action="{{ route('absences.destroy', $absence) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-xl border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50">
                                                    Atzīmēt kā klāt
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('absences.store') }}" class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                <input type="hidden" name="lesson_id" value="{{ $lesson->id }}">
                                                <input type="hidden" name="date" value="{{ $date }}">
                                                <select name="type" aria-label="Kavējuma veids" class="field w-40 py-2 text-xs">
                                                    <option value="unexcused">Neattaisnots</option>
                                                    <option value="excused">Attaisnots</option>
                                                    <option value="sick">Slimība</option>
                                                </select>
                                                <button type="submit" class="rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-rose-700">
                                                    Atzīmēt kavējumu
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-sm text-slate-500">Šajā klasē vēl nav skolēnu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                </section>
            @else
                <div class="surface-card grid min-h-64 place-items-center px-6 text-center">
                    <div>
                        <p class="font-bold text-slate-800">Izvēlies stundu, lai atvērtu žurnālu</p>
                        <p class="mt-1 text-sm text-slate-500">Tiks parādīti tikai tev piešķirto stundu skolēni.</p>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
