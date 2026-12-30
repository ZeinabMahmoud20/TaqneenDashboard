@php
    $pct = $kpis['ratio'] * 100;
    $radius = 34;
    $circumference = 2 * M_PI * $radius;
    $ringTarget = $circumference * (1 - $kpis['ratio']);

    $kpiCards = [
        [
            'label' => 'إجمالي الطلبات',
            'value' => $kpis['overall_total'],
            'hint' => 'كل الطلبات المسجّلة في النظام',
            'icon' => 'document',
            'tone' => 'bg-sage-100 text-sage-700',
            'glow' => 'from-sage-300/50 to-sage-50',
        ],
        [
            'label' => 'المنتهي',
            'value' => $kpis['finished'],
            'hint' => 'طلبات تم إنهاء إجراءاتها',
            'icon' => 'check',
            'tone' => 'bg-sky-100 text-sky-700',
            'glow' => 'from-sky-300/50 to-sky-50',
        ],
        [
            'label' => 'المتبقي',
            'value' => $kpis['remaining'],
            'hint' => 'طلبات بانتظار الإجراء',
            'icon' => 'clock',
            'tone' => 'bg-clay-100 text-clay-700',
            'glow' => 'from-clay-300/50 to-clay-50',
        ],
        [
            'label' => 'تم التعاقد',
            'value' => $kpis['contracted'],
            'hint' => 'عقود مكتملة',
            'icon' => 'shield',
            'tone' => 'bg-sand-100 text-sand-700',
            'glow' => 'from-sand-300/50 to-sand-50',
        ],
        
    ];
    $columns = collect($columns)
    ->reject(fn ($title) => trim($title) === 'منتظر البت')
    ->all();
@endphp

<div class="space-y-6">

    {{-- رأس الصفحة --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="fade-up">
            <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">
                <x-icon name="sparkles" class="h-4 w-4"/>
                نظرة عامة
            </p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">لوحة المتابعة</h2>
            <p class="mt-1.5 max-w-xl text-sm text-muted">متابعة مواقف طلبات التقنين موزّعة على المراكز والمراحل، مع أحدث التغيّرات والاتجاه الزمني.</p>
        </div>

        <div class="fade-up flex flex-wrap items-center gap-2" style="--i:1">
            @if($lastBatch)
                <span class="chip">
                    <x-icon name="calendar" class="h-4 w-4 text-sage-600"/>
                    آخر تقرير: <b class="font-semibold text-ink">{{ $lastBatch->report_date->format('Y-m-d') }}</b>
                </span>
                <span class="chip hidden sm:inline-flex">
                    <x-icon name="refresh" class="h-4 w-4 text-sage-600"/>
                    رُفع {{ $lastBatch->created_at->format('Y-m-d H:i') }}
                </span>
            @else
                <span class="chip">لم يُرفع أي ملف بعد</span>
            @endif
            @can('export')
                <a class="btn btn-primary" href="{{ route('stats.export') }}">
                    <x-icon name="download" class="h-4 w-4"/>
                    تصدير جدول المراكز
                </a>
            @endcan
        </div>
    </div>

    {{-- تنبيهات جودة البيانات --}}
    @if(count($alerts) > 0)
        <div class="grid gap-3 md:grid-cols-2">
            @foreach($alerts as $i => $a)
                <div class="fade-up flex items-start gap-3 rounded-2xl border border-sand-200 bg-sand-50/80 p-4 shadow-[0_18px_40px_-32px_rgb(195_145_74/0.6)]" style="--i:{{ $i + 2 }}">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sand-100 text-sand-700">
                        <x-icon name="alert" class="h-5 w-5"/>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-sand-900">{{ $a['label'] }}</p>
                        <p class="mt-0.5 text-xs text-sand-700/80"><b class="font-bold">{{ number_format($a['count']) }}</b> طلب يحتاج مراجعة</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- المؤشرات --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="grid grid-cols-2 gap-4 lg:col-span-2">
            @foreach($kpiCards as $i => $card)
                <div class="fade-up card card-hover group relative overflow-hidden p-5" style="--i:{{ $i + 1 }}">
                    <div class="pointer-events-none absolute -left-8 -top-8 h-24 w-24 rounded-full bg-linear-to-br {{ $card['glow'] }} opacity-70 blur-2xl"></div>
                    <div class="relative flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted">{{ $card['label'] }}</p>
                            <p class="mt-2 text-2xl font-bold tabular-nums tracking-tight text-ink"
                               data-count-to="{{ $card['value'] }}" data-count-decimals="0">{{ number_format($card['value']) }}</p>
                            <p class="mt-1 truncate text-[11px] text-muted/80">{{ $card['hint'] }}</p>
                        </div>
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $card['tone'] }} ring-1 ring-inset ring-white/50 transition-transform duration-300 group-hover:-rotate-6 group-hover:scale-110">
                            <x-icon :name="$card['icon']" class="h-5 w-5"/>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- نسبة الإنجاز --}}
        <div class="fade-up card relative overflow-hidden p-5" style="--i:5">
            <div class="pointer-events-none absolute -left-10 -top-10 h-32 w-32 rounded-full bg-linear-to-br from-sage-200/60 to-sage-50 blur-2xl"></div>
            <div class="relative flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-muted">نسبة الإنجاز</p>
                    <p class="mt-1 text-sm font-semibold text-ink">تم إنهاء {{ number_format($kpis['finished']) }} من {{ number_format($kpis['total']) }}</p>
                </div>
                <span class="chip chip-sm bg-sage-100 text-sage-700">
                    <span class="dot bg-sage-500"></span>
                    تقدّم
                </span>
            </div>

            <div class="relative mt-5 flex items-center gap-5">
                <div class="relative h-28 w-28 shrink-0">
                    <svg viewBox="0 0 84 84" class="h-full w-full -rotate-90">
                        <defs>
                            <linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#a3c5b7"/>
                                <stop offset="100%" stop-color="#3a5a4d"/>
                            </linearGradient>
                        </defs>
                        <circle cx="42" cy="42" r="{{ $radius }}" fill="none" stroke="#e4eee9" stroke-width="9"/>
                        <circle class="ring-anim" cx="42" cy="42" r="{{ $radius }}" fill="none"
                                stroke="url(#ringGrad)" stroke-width="9" stroke-linecap="round"
                                stroke-dasharray="{{ $circumference }}"
                                style="--c:{{ $circumference }}; --target:{{ $ringTarget }}"/>
                    </svg>
                    <div class="absolute inset-0 grid place-items-center">
                        <span class="text-lg font-bold tabular-nums text-ink"
                              data-count-to="{{ $pct }}" data-count-decimals="1" data-count-suffix="%">{{ number_format($pct, 1) }}%</span>
                    </div>
                </div>

                <div class="min-w-0 flex-1 space-y-3 text-xs">
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <span class="text-muted">منتهي</span>
                            <b class="tabular-nums text-ink">{{ number_format($kpis['finished']) }}</b>
                        </div>
                        <div class="bar h-1.5"><div class="bar-fill h-full" style="width: {{ $kpis['total'] > 0 ? $kpis['finished'] / $kpis['total'] * 100 : 0 }}%"></div></div>
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <span class="text-muted">متبقي</span>
                            <b class="tabular-nums text-ink">{{ number_format($kpis['remaining']) }}</b>
                        </div>
                        <div class="bar h-1.5"><div class="bar-fill bar-fill-clay h-full" style="width: {{ $kpis['total'] > 0 ? $kpis['remaining'] / $kpis['total'] * 100 : 0 }}%"></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- إحصائيات المراكز --}}
    <section class="fade-up card overflow-hidden" style="--i:6">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sage-100 text-sage-700">
                    <x-icon name="building" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">إحصائيات المراكز</h3>
                    <p class="text-[11px] text-muted">بنفس بنية شيت «قانون 168»</p>
                </div>
            </div>
            <span class="chip">{{ number_format($rows->count()) }} صف</span>
        </div>

        <div class="overflow-x-auto">
            <table class="table-pro min-w-full text-center">
                <thead>
                <tr>
                    <th class="sticky right-0 z-10 bg-canvas! text-right">المركز</th>
                    @foreach($columns as $title)
                        <th>{{ $title }}</th>
                    @endforeach
                    <th>نسبة الإنجاز</th>
                </tr>
                </thead>
                <tbody>
                @foreach($rows->sortBy(fn ($row) => [$row['center_id'] === null, -$row['progress_ratio']]) as $r)
                    @php
                        $isTotal = $r['center_id'] === null;
                    @endphp
                    <tr class="{{ $isTotal ? 'bg-sage-50 font-semibold' : '' }}">
                        <td class="sticky right-0 z-10 text-right font-semibold {{ $isTotal ? 'bg-sage-50! text-sage-900' : 'bg-white!' }}">{{ $r['center_name'] }}</td>
                        @foreach(array_keys($columns) as $k)
                            <td class="tabular-nums {{ $k === 'sent_to_military' && $r[$k] < 0 ? 'font-semibold text-clay-600' : 'text-ink/80' }}">
                                {{ number_format($r[$k]) }}
                            </td>
                        @endforeach
                        <td>
                            <div class="flex items-center justify-center gap-2">
                                <div class="bar h-1.5 w-16">
                                    <div class="bar-fill h-full {{ $r['progress_ratio'] >= 1 ? 'from-sage-700 to-sage-500' : '' }}" style="width: {{ min(100, $r['progress_ratio'] * 100) }}%"></div>
                                </div>
                                <span class="w-11 text-left text-[11px] tabular-nums text-muted">{{ number_format($r['progress_ratio'] * 100, 1) }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="border-t border-line bg-canvas/50 px-5 py-3 text-[11px] leading-relaxed text-muted">
            الأعمدة F وG وI وJ وK وN وP من الإدخال اليدوي (آخر إدخال لكل مركز)، وعمود «مرسل للمساحة العسكرية» هو الباقي بمعادلة الشيت.
        </p>
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- توزيع المراحل --}}
        <section class="fade-up card" style="--i:7">
            <div class="card-head">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-100 text-sky-700">
                        <x-icon name="chart" class="h-5 w-5"/>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-ink">توزيع الطلبات على المراحل</h3>
                        <p class="text-[11px] text-muted">إجمالي الطلبات في كل مرحلة</p>
                    </div>
                </div>
                <span class="chip">{{ number_format($stages->sum('count')) }} طلب</span>
            </div>

            <div class="space-y-4 p-5">
                @php
                    $max = max(1, (int) $stages->max('count'));
                @endphp
                @forelse($stages as $i => $s)
                    <div class="fade-up" style="--i:{{ $i + 8 }}">
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium text-ink">{{ $s['name'] }}</span>
                            <b class="tabular-nums text-sage-700">{{ number_format($s['count']) }}</b>
                        </div>
                        <div class="bar">
                            <div class="bar-fill h-full" style="width: {{ $s['count'] / $max * 100 }}%"></div>
                        </div>
                        @if(count($s['statuses']) > 0)
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach($s['statuses'] as $st)
                                    <span class="chip chip-sm">{{ $st['name'] }} <b class="font-semibold text-ink">{{ number_format($st['count']) }}</b></span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="grid place-items-center gap-2 py-10 text-center text-sm text-muted">
                        <x-icon name="inbox" class="h-8 w-8 text-sage-300"/>
                        لا توجد بيانات مراحل بعد.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- ما تغيّر --}}
        <section class="fade-up card" style="--i:8">
            <div class="card-head">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-sand-100 text-sand-700">
                        <x-icon name="refresh" class="h-5 w-5"/>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-ink">ما تغيّر في آخر رفعة</h3>
                        <p class="text-[11px] text-muted">انتقالات المواقف في أحدث تقرير</p>
                    </div>
                </div>
                @if($changes['batch'])
                    <span class="chip chip-sm bg-sand-100 text-sand-700">{{ number_format($changes['total']) }} تغيّر</span>
                @endif
            </div>

            <div class="p-5">
                @if($changes['batch'])
                    <p class="mb-4 text-sm text-muted">
                        <b class="font-semibold text-ink">{{ number_format($changes['total']) }}</b> طلب انتقل من موقف إلى آخر
                        (تقرير {{ $changes['batch']->report_date }}).
                    </p>
                    <ol class="relative space-y-3 before:absolute before:inset-y-1 before:right-[7px] before:w-px before:bg-line">
                        @forelse($changes['rows'] as $c)
                            <li class="relative flex items-start gap-3">
                                <span class="relative z-10 mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full bg-sage-100 ring-4 ring-white">
                                    <span class="h-1.5 w-1.5 rounded-full bg-sage-500"></span>
                                </span>
                                <div class="min-w-0 flex-1 rounded-xl border border-line bg-canvas/40 px-3 py-2 transition hover:border-sage-200 hover:bg-sage-50/60">
                                    <a class="text-sm font-semibold text-sage-700 hover:text-sage-900 hover:underline" href="{{ route('requests.show', $c->request_id) }}" wire:navigate>{{ $c->request_number }}</a>
                                    <p class="mt-0.5 text-[11px] text-muted">{{ $c->old_name }} <span class="mx-1 text-sage-400">←</span> <b class="font-semibold text-ink">{{ $c->new_name }}</b></p>
                                </div>
                            </li>
                        @empty
                            <li class="flex items-center gap-2 py-2 text-sm text-muted">
                                <x-icon name="check" class="h-5 w-5 text-sage-500"/>
                                لا تغيّرات في المواقف.
                            </li>
                        @endforelse
                    </ol>
                    @if($changes['total'] > $changes['rows']->count())
                        <p class="mt-3 text-[11px] text-muted">يظهر أحدث {{ $changes['rows']->count() }} فقط.</p>
                    @endif
                @else
                    <div class="grid place-items-center gap-2 py-10 text-center text-sm text-muted">
                        <x-icon name="inbox" class="h-8 w-8 text-sage-300"/>
                        لا توجد رفعات بعد.
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- الاتجاه الزمني --}}
    <section class="fade-up card overflow-hidden" style="--i:9">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sage-100 text-sage-700">
                    <x-icon name="trend" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">الاتجاه الزمني للمراحل</h3>
                    <p class="text-[11px] text-muted">البيانات تبدأ من أول رفعة، وتحتاج رفعتين على الأقل.</p>
                </div>
            </div>
            @if(count($trend['dates']) > 0)
                <span class="chip">{{ count($trend['dates']) }} لقطة</span>
            @endif
        </div>

        @if(count($trend['dates']) > 0)
            <div class="overflow-x-auto">
                <table class="table-pro min-w-full text-center">
                    <thead>
                    <tr>
                        <th class="text-right">المرحلة</th>
                        @foreach($trend['dates'] as $d)
                            <th>{{ $d }}</th>
                        @endforeach
                        <th>المنحنى</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($trend['stages'] as $name => $vals)
                        @php
                            $values = array_values($vals);
                            $min = min($values);
                            $max = max($values);
                            $range = max(1, $max - $min);
                            $count = max(1, count($values) - 1);
                            $points = collect($values)->map(fn ($v, $i) => round($i / $count * 100, 2).','.round(30 - (($v - $min) / $range) * 24, 2))->implode(' ');
                        @endphp
                        <tr>
                            <td class="text-right font-semibold text-ink">{{ $name }}</td>
                            @foreach($values as $v)
                                <td class="tabular-nums text-ink/80">{{ number_format($v) }}</td>
                            @endforeach
                            <td>
                                <svg viewBox="0 0 100 32" preserveAspectRatio="none" class="mx-auto h-7 w-24 text-sage-500">
                                    <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                                </svg>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="grid place-items-center gap-2 px-5 py-12 text-center">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sage-50 text-sage-400">
                    <x-icon name="trend" class="h-6 w-6"/>
                </span>
                <p class="text-sm font-medium text-ink">لا توجد لقطات زمنية بعد</p>
                <p class="text-xs text-muted">ارفع تقريرين على الأقل لرؤية الاتجاه.</p>
            </div>
        @endif
    </section>
</div>
