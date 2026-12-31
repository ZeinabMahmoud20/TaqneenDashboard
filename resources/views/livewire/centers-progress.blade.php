<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-ink">نسبة الإنجاز بالمراكز</h2>
        <p class="mt-1.5 text-sm text-muted">المراكز مترتبة من الأعلى إنجازًا للأقل. الخط الأفقي يمثل النسبة العامة.</p>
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
</div>