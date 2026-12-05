<div class="space-y-5">
    @php
        $icons = [
            'البيانات الأساسية' => 'document',
            'الموقف' => 'refresh',
            'المعاينة' => 'search',
            'المساحة العسكرية والبت' => 'shield',
            'التعاقد' => 'check',
        ];

        $sections = [
            'البيانات الأساسية' => [
                'المركز' => $r->center?->name ?? '— (غير معروف: '.$r->center_raw.')',
                'الشياخة' => $r->shiakha, 'النشاط' => $r->activity,
                'تاريخ الطلب' => $r->request_date?->format('Y-m-d'), 'تاريخ الاستلام' => $r->received_at?->format('Y-m-d H:i'),
                'المساحة (فدان)' => $r->area_feddan, 'المساحة (متر)' => $r->area_meter, 'التفويض' => $r->authorization_text,
            ],
            'الموقف' => [
                'المرحلة' => $r->status->stage->name_ar, 'الموقف' => $r->status->name,
                'حالة الاستيفاء' => $r->compliance?->name, 'تاريخ الرد' => $r->replied_at?->format('Y-m-d H:i'),
            ],
            'المعاينة' => [
                'تاريخ المعاينة' => $r->inspection_date?->format('Y-m-d'), 'مساحة الأرض الزراعية' => $r->agricultural_area,
                'مساحة أرض المباني' => $r->building_area, 'قرار لجنة المعاينة' => $r->inspection_decision, 'الملاحظات' => $r->inspection_notes,
            ],
            'المساحة العسكرية والبت' => [
                'السبب' => $r->reason, 'ملاحظات الدراسة' => $r->review_notes,
                'قرار البت' => $r->decision, 'تاريخ البت' => $r->decision_date?->format('Y-m-d'),
            ],
            'التعاقد' => [
                'تاريخ التعاقد' => $r->contract_date?->format('Y-m-d'), 'سعر الفدان' => $r->feddan_price, 'سعر المتر' => $r->meter_price,
                'نوع التعاقد' => $r->contract_type, 'عدد الأقساط' => $r->installments_count,
                'مساحة التعاقد (فدان)' => $r->contract_area_feddan, 'مساحة التعاقد (متر)' => $r->contract_area_meter,
            ],
        ];
    @endphp

    {{-- رأس الصفحة --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="fade-up">
            <a href="{{ url()->previous() }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-sage-700 transition hover:text-sage-900">
                <x-icon name="arrow-back" class="h-4 w-4"/>
                رجوع
            </a>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">طلب رقم {{ $r->request_number }}</h2>
            <p class="mt-1 text-sm text-muted">تفاصيل الطلب الكاملة، موقفه الحالي، وسجل انتقالاته.</p>
        </div>

        <div class="fade-up flex flex-wrap items-center gap-2" style="--i:1">
            <span class="chip bg-sand-50 text-sand-700">
                <x-icon name="chart" class="h-4 w-4"/>
                {{ $r->status->stage->name_ar }}
            </span>
            <span class="chip bg-sage-100 text-sage-700">
                <span class="dot bg-sage-500"></span>
                {{ $r->status->name }}
            </span>
        </div>
    </div>

    {{-- البيانات الشخصية الحساسة --}}
    @if($canSee)
        <section class="fade-up overflow-hidden rounded-card border border-sand-200 bg-sand-50/70 shadow-soft" style="--i:2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-200/70 px-5 py-4">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-sand-100 text-sand-700">
                        <x-icon name="lock" class="h-5 w-5"/>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-sand-900">البيانات الشخصية</h3>
                        <p class="text-[11px] text-sand-700/80">بيانات حساسة — كل اطلاع يُسجَّل في سجل التدقيق.</p>
                    </div>
                </div>
                @unless($revealed)
                    <button wire:click="reveal" wire:confirm="سيُسجَّل اطلاعك على البيانات الكاملة في سجل التدقيق. متابعة؟"
                            class="btn btn-sand py-2!">
                        <x-icon name="user" class="h-4 w-4"/>
                        كشف البيانات كاملة
                    </button>
                @endunless
            </div>
            <dl class="grid gap-3 p-5 text-sm sm:grid-cols-2 md:grid-cols-4">
                @foreach($sensitive as $k => $v)
                    <div class="rounded-xl border border-sand-200/60 bg-white/70 px-3 py-2">
                        <dt class="text-[11px] text-sand-700/80">{{ $k }}</dt>
                        <dd class="mt-0.5 font-medium text-ink" dir="auto">{{ $v ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- الأقسام --}}
    <div class="grid gap-4 xl:grid-cols-2">
        @foreach($sections as $title => $fields)
            <section class="fade-up card overflow-hidden" style="--i:{{ $loop->index + 3 }}">
                <div class="card-head">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-sage-100 text-sage-700">
                            <x-icon :name="$icons[$title] ?? 'document'" class="h-5 w-5"/>
                        </span>
                        <h3 class="text-sm font-bold text-ink">{{ $title }}</h3>
                    </div>
                </div>
                <dl class="grid gap-2.5 p-5 text-sm sm:grid-cols-2">
                    @foreach($fields as $k => $v)
                        <div class="rounded-xl border border-line bg-canvas/30 px-3 py-2.5 transition hover:border-sage-200 hover:bg-sage-50/50">
                            <dt class="text-[11px] text-muted">{{ $k }}</dt>
                            <dd class="mt-0.5 whitespace-pre-line font-medium text-ink" dir="auto">{{ $v ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>

    {{-- السجل --}}
    <section class="fade-up card overflow-hidden" style="--i:{{ count($sections) + 3 }}">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-100 text-sky-700">
                    <x-icon name="clock" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">تاريخ المواقف</h3>
                    <p class="text-[11px] text-muted">يبدأ من أول رفعة لهذا الطلب فقط.</p>
                </div>
            </div>
            <span class="chip">{{ number_format($r->history->count()) }} حدث</span>
        </div>

        <ol class="relative space-y-4 p-5 before:absolute before:inset-y-6 before:right-[31px] before:w-px before:bg-line">
            @forelse($r->history as $h)
                <li class="relative flex items-start gap-3">
                    <span class="relative z-10 mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full bg-sage-100 ring-4 ring-white">
                        <span class="h-2 w-2 rounded-full bg-sage-500"></span>
                    </span>
                    <div class="min-w-0 flex-1 rounded-xl border border-line bg-canvas/30 px-3.5 py-3">
                        <p class="text-[11px] tabular-nums text-muted">{{ $h->changed_at->format('Y-m-d H:i') }}</p>
                        <p class="mt-1 text-sm text-ink">
                            @if($h->oldStatus)
                                <span class="text-muted">{{ $h->oldStatus->name }}</span>
                                <span class="mx-1.5 text-sage-400">←</span>
                                <b class="font-semibold text-sage-800">{{ $h->newStatus->name }}</b>
                            @else
                                أول ظهور: <b class="font-semibold text-sage-800">{{ $h->newStatus->name }}</b>
                            @endif
                        </p>
                    </div>
                </li>
            @empty
                <li class="grid place-items-center gap-2 py-8 text-center text-sm text-muted">
                    <x-icon name="inbox" class="h-8 w-8 text-sage-300"/>
                    لا يوجد سجل بعد.
                </li>
            @endforelse
        </ol>
    </section>
</div>
