<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        <div class="mb-7">
            <p class="muted-label mb-2">Mācību nedēļa</p>
            <h1 class="page-heading">Stundu saraksts</h1>
        </div>
        @php $days = [1 => 'Pirmdiena', 2 => 'Otrdiena', 3 => 'Trešdiena', 4 => 'Ceturtdiena', 5 => 'Piektdiena']; @endphp
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            @foreach ($days as $n => $label)
                <section class="surface-card min-h-80 p-4">
                    <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-sm font-bold text-slate-900">{{ $label }}</h2>
                        <span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-500">{{ count($lessons[$n] ?? []) }}</span>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($lessons[$n] ?? [] as $l)
                            <article class="soft-card p-3">
                                <div class="flex items-start gap-3">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-indigo-600 text-xs font-bold text-white">{{ $l->lesson_no }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-800">{{ $l->teaching->subject->name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $l->teaching->schoolClass->name }}</p>
                                        @if($l->room)<p class="mt-1 text-xs font-semibold text-indigo-600">Kab. {{ $l->room }}</p>@endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="grid min-h-24 place-items-center rounded-xl border border-dashed border-slate-200 text-xs text-slate-400">Nav stundu</div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
