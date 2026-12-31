<div id="print-area" class="space-y-6" dir="rtl">
    <style>
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            #print-area { position: absolute; inset: 0 0 auto 0; }
            #print-area .no-print { display: none !important; }
            #print-area .overflow-x-auto { overflow: visible !important; }
            #print-area .min-w-max { min-width: 0 !important; flex-wrap: wrap; }
            #print-area .print-panel { display: block !important; break-inside: avoid; }
            #print-area li, #print-area button { break-inside: avoid; }
        }
    </style>

    <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-2xl font-bold text-ink">نسبة الإنجاز بالمراكز</h2>
        <p class="mt-1.5 text-sm text-muted">المراكز مترتبة من الأعلى إنجازًا للأقل. الخط الأفقي يمثل النسبة العامة.</p>
    </div>
        <button type="button" class="btn btn-primary no-print" onclick="window.print()">
            <x-icon name="download" class="h-4 w-4"/>
            تصدير PDF
        </button>
    </div>

    <section class="card">
        <div class="card-head">
            <span class="chip">النسبة العامة: <b class="tabular-nums text-ink">{{ number_format($overall, 1) }}%</b></span>
            <span class="chip">{{ number_format($centers->count()) }} مركز</span>
        </div>

        @if($centers->isEmpty())
            <p class="py-10 text-center text-sm text-muted">لا توجد بيانات بعد. ارفع تقرير Excel لعرض نسب المراكز.</p>
        @else
            <div class="overflow-x-auto p-5">
                <ul class="flex min-w-max items-start gap-3">
                    @foreach($centers as $c)
                        <li class="flex w-20 flex-col items-center gap-2 text-center">
                            <b class="text-xs tabular-nums text-ink">{{ number_format($c['percent'], 1) }}%</b>

                            <div class="relative h-64 w-full" role="img"
                                 aria-label="{{ $c['name'] }}: {{ number_format($c['percent'], 1) }}%">
                                <div class="absolute inset-y-0 left-1/2 flex w-8 -translate-x-1/2 items-end overflow-hidden rounded-t-lg bg-sage-50">
                                    <div class="w-full rounded-t-lg bg-sage-500" style="height: {{ max(0, min(100, $c['percent'])) }}%"></div>
                                </div>
                                <span class="absolute -inset-x-1.5 h-0.5 bg-clay-600"
                                      style="bottom: {{ max(0, min(100, $overall)) }}%"
                                      title="النسبة العامة {{ number_format($overall, 1) }}%"></span>
                            </div>

                            <span class="text-xs font-semibold text-ink">{{ $c['name'] }}</span>
                            @if($c['finished'] !== null && $c['total'] !== null)
                                <span class="text-[11px] tabular-nums text-muted">{{ number_format($c['finished']) }} من {{ number_format($c['total']) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    <section class="card" x-data="{ selected: null }">
        <div class="card-head flex-wrap gap-3">
            <div>
                <h3 class="text-sm font-bold text-ink">مواقف الطلبات بكل مركز</h3>
                <p class="no-print text-[11px] text-muted">اضغط على أعمدة المركز لعرض الأرقام.</p>
            </div>
            <div class="flex flex-wrap gap-3 text-xs text-muted">
                @foreach($series as $s)
                    <span class="flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm" style="background: {{ $s['color'] }}"></span>{{ $s['label'] }}
                    </span>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto p-5">
            <div class="flex min-w-max items-start gap-4">
                @foreach($centers as $i => $c)
                    <button type="button" class="rounded-xl p-2 text-center hover:bg-sage-50 focus-visible:outline-2"
                            x-on:click="selected = selected === {{ $i }} ? null : {{ $i }}"
                            x-bind:class="selected === {{ $i }} && 'bg-sage-50 ring-1 ring-sage-300'"
                            x-bind:aria-pressed="selected === {{ $i }}">
                        <span class="flex h-56 items-end justify-center gap-1">
                            @foreach($series as $k => $s)
                                <span class="w-3 rounded-t" style="height: {{ max(0, $c['counts'][$k]) / $max * 100 }}%; background: {{ $s['color'] }}"></span>
                            @endforeach
                        </span>
                        <span class="mt-2 block text-xs font-semibold text-ink">{{ $c['name'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        @foreach($centers as $i => $c)
            <div class="print-panel border-t border-line p-5" x-show="selected === {{ $i }}" x-cloak>
                <h4 class="mb-3 text-sm font-bold text-ink">{{ $c['name'] }}</h4>
                <dl class="grid grid-cols-2 gap-3 md:grid-cols-5">
                    @foreach($series as $k => $s)
                        <div class="rounded-xl border border-line p-3" style="border-top: 3px solid {{ $s['color'] }}">
                            <dt class="text-[11px] text-muted">{{ $s['label'] }}</dt>
                            <dd class="mt-1 text-xl font-bold tabular-nums text-ink">{{ number_format($c['counts'][$k]) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endforeach
    </section>
</div>