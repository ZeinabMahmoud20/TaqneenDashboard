<div class="space-y-6">

    {{-- رأس الصفحة --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="fade-up">
            <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">
                <x-icon name="chart" class="h-4 w-4"/>
                تحليل الأداء
            </p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">نسبة الإنجاز لكل مركز</h2>
            <p class="mt-1.5 max-w-2xl text-sm text-muted">
                نسبة الطلبات المنجزة (تعاقد / استرداد / صرف منفعة / مغلق) من إجمالي الطلبات المستلمة لكل مركز،
                مرتبة من الأعلى إنجازًا إلى الأقل.
            </p>
        </div>

        <div class="fade-up flex flex-wrap items-center gap-2" style="--i:1">
            @if($dateFrom !== '' || $dateTo !== '')
                <span class="chip">
                    <x-icon name="calendar" class="h-4 w-4 text-sage-600"/>
                    الفترة: <b class="font-semibold text-ink" dir="ltr">{{ $dateFrom ?: '…' }} ← {{ $dateTo ?: '…' }}</b>
                </span>
            @else
                <span class="chip">
                    <x-icon name="calendar" class="h-4 w-4 text-sage-600"/>
                    كل الفترات
                </span>
            @endif

            @can('export')
                <a class="btn btn-primary" href="{{ route('completion.export', $exportQuery) }}">
                    <x-icon name="download" class="h-4 w-4"/>
                    تصدير Excel
                </a>
            @endcan
        </div>
    </div>

    {{-- فلتر الفترة --}}
    <section class="fade-up card flex flex-wrap items-end gap-3 p-4" style="--i:2">
        <div class="flex items-center gap-2.5 sm:me-auto">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sage-100 text-sage-700">
                <x-icon name="filter" class="h-5 w-5"/>
            </span>
            <div>
                <h3 class="text-sm font-bold text-ink">فلتر الفترة</h3>
                <p class="text-[11px] text-muted">حسب تاريخ استلام الطلب (من - إلى)</p>
            </div>
        </div>

        <div>
            <label for="completion-date-from" class="label">من تاريخ</label>
            <input id="completion-date-from" type="date" wire:model.live="dateFrom" class="input w-44" dir="ltr"/>
        </div>
        <div>
            <label for="completion-date-to" class="label">إلى تاريخ</label>
            <input id="completion-date-to" type="date" wire:model.live="dateTo" class="input w-44" dir="ltr"/>
        </div>

        @if($dateFrom !== '' || $dateTo !== '')
            <button type="button" class="btn btn-ghost" wire:click="resetFilters">
                <x-icon name="close" class="h-4 w-4"/>
                مسح الفلتر
            </button>
        @endif

        <span wire:loading wire:target="dateFrom,dateTo,resetFilters" class="chip chip-sm bg-sage-100 text-sage-700">
            <x-icon name="refresh" class="h-3.5 w-3.5 animate-spin"/>
            جارٍ التحديث…
        </span>

        @if($swapped)
            <p class="w-full text-xs text-sand-700">تم تبديل تاريخي البداية والنهاية لأن تاريخ البداية كان بعد النهاية.</p>
        @endif
        @error('dateFrom') <p class="w-full text-xs text-clay-600">{{ $message }}</p> @enderror
        @error('dateTo') <p class="w-full text-xs text-clay-600">{{ $message }}</p> @enderror
    </section>

    {{-- الإجمالي العام --}}
    <section class="fade-up card relative overflow-hidden p-5" style="--i:3">
        <div class="pointer-events-none absolute -left-10 -top-10 h-40 w-40 rounded-full bg-linear-to-br from-sage-200/60 to-sage-50 blur-2xl"></div>

        <div class="relative flex flex-col items-center gap-6 sm:flex-row">
            <div class="relative h-40 w-40 shrink-0"
                 data-donut
                 data-completed="{{ $total['completed'] }}"
                 data-remaining="{{ $total['remaining'] }}"
                 data-color="#3a5a4d">
                <canvas role="img" aria-label="نسبة الإنجاز الإجمالية"></canvas>
                <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
                    <div>
                        <span class="block text-2xl font-bold tabular-nums text-ink">{{ number_format($total['ratio'] * 100, 1) }}%</span>
                        <span class="mt-0.5 block text-[11px] font-medium text-muted">{{ number_format($total['completed']) }} / {{ number_format($total['total']) }}</span>
                    </div>
                </div>
            </div>

            <div class="w-full min-w-0 flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">نسبة الإنجاز الإجمالية</p>
                        <h3 class="mt-1 text-lg font-bold text-ink">إجمالي كل المراكز</h3>
                    </div>
                    <span class="chip">{{ number_format($centers->count()) }} مركز</span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-line bg-white/70 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-medium text-muted">إجمالي الطلبات</p>
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-sky-100 text-sky-700">
                                <x-icon name="document" class="h-4 w-4"/>
                            </span>
                        </div>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-ink">{{ number_format($total['total']) }}</p>
                    </div>

                    <div class="rounded-2xl border border-line bg-white/70 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-medium text-muted">المنجز</p>
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-sage-100 text-sage-700">
                                <x-icon name="check" class="h-4 w-4"/>
                            </span>
                        </div>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-sage-700">{{ number_format($total['completed']) }}</p>
                    </div>

                    <div class="rounded-2xl border border-line bg-white/70 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-medium text-muted">المتبقي</p>
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-clay-100 text-clay-700">
                                <x-icon name="clock" class="h-4 w-4"/>
                            </span>
                        </div>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-clay-600">{{ number_format($total['remaining']) }}</p>
                    </div>
                </div>

                <p class="mt-3 text-[11px] text-muted">
                    المنجز = التعاقد + الاسترداد + صرف المنفعة + المغلق. اضغط على أي دائرة لعرض تفاصيلها.
                </p>
            </div>
        </div>
    </section>

    {{-- دوائر المراكز --}}
    <section class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h3 class="section-title">
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-sage-100 text-sage-700">
                        <x-icon name="building" class="h-4 w-4"/>
                    </span>
                    نسبة الإنجاز لكل مركز
                </h3>
                <p class="mt-1 text-xs text-muted">مرتبة من الأعلى إنجازًا إلى الأقل.</p>
            </div>
            <span class="chip">{{ number_format($centers->count()) }} مركز</span>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($centers as $i => $r)
                <article wire:key="completion-center-{{ $r['center_id'] }}"
                         class="fade-up card card-hover flex flex-col items-center p-5 text-center"
                         style="--i:{{ $i + 4 }}">
                    <div class="flex w-full items-start justify-between gap-2">
                        <span class="chip chip-sm shrink-0">#{{ $i + 1 }}</span>
                        <h4 class="min-w-0 flex-1 text-sm font-bold leading-snug text-ink" title="{{ $r['center_name'] }}">{{ $r['center_name'] }}</h4>
                    </div>

                    <div class="relative my-3 h-36 w-36"
                         data-donut
                         data-completed="{{ $r['completed'] }}"
                         data-remaining="{{ $r['remaining'] }}"
                         data-color="#5a8b7a">
                        <canvas role="img" aria-label="نسبة إنجاز {{ $r['center_name'] }}"></canvas>
                        <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
                            <div>
                                <span class="block text-xl font-bold tabular-nums text-ink">{{ number_format($r['ratio'] * 100, 1) }}%</span>
                                <span class="mt-0.5 block text-[10px] font-medium text-muted">{{ number_format($r['completed']) }} / {{ number_format($r['total']) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="w-full space-y-1.5 text-[11px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted">المنجز</span>
                            <b class="tabular-nums text-sage-700">{{ number_format($r['completed']) }}</b>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted">المتبقي</span>
                            <b class="tabular-nums text-clay-600">{{ number_format($r['remaining']) }}</b>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-muted">إجمالي الطلبات</span>
                            <b class="tabular-nums text-ink">{{ number_format($r['total']) }}</b>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- جدول التفاصيل --}}
    <section class="fade-up card overflow-hidden" style="--i:5">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-100 text-sky-700">
                    <x-icon name="chart" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">جدول التفاصيل</h3>
                    <p class="text-[11px] text-muted">أرقام ونِسب الإنجاز لكل مركز</p>
                </div>
            </div>
            <span class="chip">{{ number_format($total['total']) }} طلب</span>
        </div>

        <div class="overflow-x-auto">
            <table class="table-pro min-w-full text-center">
                <thead>
                <tr>
                    <th>#</th>
                    <th class="text-right">المركز</th>
                    <th>إجمالي الطلبات</th>
                    <th>المنجز</th>
                    <th>المتبقي</th>
                    <th>نسبة الإنجاز</th>
                </tr>
                </thead>
                <tbody>
                @foreach($centers as $i => $r)
                    <tr wire:key="completion-row-{{ $r['center_id'] }}">
                        <td class="tabular-nums text-muted">{{ $i + 1 }}</td>
                        <td class="text-right font-semibold text-ink">{{ $r['center_name'] }}</td>
                        <td class="tabular-nums text-ink/80">{{ number_format($r['total']) }}</td>
                        <td class="tabular-nums font-semibold text-sage-700">{{ number_format($r['completed']) }}</td>
                        <td class="tabular-nums text-clay-600">{{ number_format($r['remaining']) }}</td>
                        <td>
                            <div class="flex items-center justify-center gap-2">
                                <div class="bar h-1.5 w-24">
                                    <div class="bar-fill h-full" style="width: {{ min(100, $r['ratio'] * 100) }}%"></div>
                                </div>
                                <span class="w-12 text-left text-[11px] font-semibold tabular-nums text-ink">{{ number_format($r['ratio'] * 100, 1) }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <tr class="bg-sage-50 font-semibold">
                    <td></td>
                    <td class="text-right text-sage-900">{{ $total['center_name'] }}</td>
                    <td class="tabular-nums text-ink">{{ number_format($total['total']) }}</td>
                    <td class="tabular-nums text-sage-700">{{ number_format($total['completed']) }}</td>
                    <td class="tabular-nums text-clay-600">{{ number_format($total['remaining']) }}</td>
                    <td>
                        <div class="flex items-center justify-center gap-2">
                            <div class="bar h-1.5 w-24">
                                <div class="bar-fill h-full from-sage-700 to-sage-500" style="width: {{ min(100, $total['ratio'] * 100) }}%"></div>
                            </div>
                            <span class="w-12 text-left text-[11px] font-semibold tabular-nums text-ink">{{ number_format($total['ratio'] * 100, 1) }}%</span>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
