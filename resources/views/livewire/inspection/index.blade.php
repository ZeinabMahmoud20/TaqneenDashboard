<div dir="rtl" class="space-y-4">



    {{-- ملخص المراكز --}}
    <section class="fade-up card overflow-hidden" style="--i:1">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th>المركز</th>
                    <th>بالمنظومة</th>
                    <th>بالمراكز</th>
                    <th>الرفع المساحي</th>
                    
                </tr>
                </thead>
                <tbody>
                @foreach ($summary as $s)
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-ink">{{ $s->name ?? 'بدون مركز' }}</td>
                        <td class="tabular-nums text-ink/80">{{ $s->total }}</td>
                        <td class="tabular-nums text-muted">{{ $s->at_center }}</td>
                        <td class="tabular-nums text-muted">{{ $s->survey }}</td>

                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-line bg-sage-50 font-bold text-ink">
                        <td class="whitespace-nowrap">الإجمالي</td>
                        <td class="tabular-nums">{{ $summary->sum('total') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('at_center') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('survey') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    {{-- الفلاتر --}}
<section class="fade-up card flex flex-wrap items-center gap-4 px-4 py-3" style="--i:2">
    <input type="search" wire:model.live.debounce.400ms="search"
        class="rounded-lg border-line text-sm"
        placeholder="بحث برقم الطلب أو اسم مقدم الطلب"
        aria-label="بحث برقم الطلب أو اسم مقدم الطلب">

    <select wire:model.live="center" class="rounded-lg border-line text-sm" aria-label="المركز">
        <option value="">كل المراكز</option>
        @foreach ($centers as $c)
            <option value="{{ $c->id }}">{{ $c->name }}</option>
        @endforeach
    </select>

    <select wire:model.live="choiceFilter" class="rounded-lg border-line text-sm" aria-label="حالة المعاينة">
        <option value="">الكل</option>
        <option value="center">منتظر المعاينة بالمراكز</option>
        <option value="survey">منتظر الرفع المساحي</option>
    </select>
</section>

    {{-- الجدول --}}
    <section class="fade-up card overflow-hidden" style="--i:3">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th>رقم الطلب</th>
                    <th>مقدم الطلب</th>
                    <th>المركز</th>
                    <th>الشياخة</th>
                    <th>النشاط</th>
                    <th>حالة المعاينة</th>
                    <th>آخر تعديل</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($requests as $r)
                    <tr class="group" wire:key="request-{{ $r->request_id }}-{{ $r->history_id }}">
                        <td>
                            <a class="inline-flex items-center gap-1.5 font-semibold text-sage-700 transition hover:text-sage-900 hover:underline" href="{{ route('requests.show', $r->request_id) }}" wire:navigate>
                                {{ $r->request_number }}
                                <x-icon name="chevron" class="h-3.5 w-3.5 -rotate-90 text-sage-400 opacity-0 transition group-hover:opacity-100"/>
                            </a>
                        </td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->applicant_name }}</td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->center_name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->shiakha }}</td>
                        <td class="whitespace-nowrap">
                            <span class="chip chip-sm {{ $r->activity === 'مبانى' ? 'bg-sky-100 text-sky-700' : 'bg-sage-100 text-sage-700' }}">{{ $r->activity }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <select class="min-w-48 rounded-lg border-line text-[12px]" aria-label="حالة الطلب {{ $r->request_number }}"
                                wire:change="choose({{ $r->request_id }}, $event.target.value)">
                            <option value="center" @selected($r->choice !== 'survey')>منتظر المعاينة بالمراكز</option>
                            <option value="survey" @selected($r->choice === 'survey')>منتظر الرفع المساحي</option>
                        </select>
                        </td>
                        <td class="whitespace-nowrap text-[12px] text-muted">
                            {{ $r->user_name ?? '—' }}
                            <span class="tabular-nums" dir="ltr">{{ $r->chosen_at }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="grid place-items-center gap-2 py-14 text-center">
                                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sage-50 text-sage-400">
                                    <x-icon name="inbox" class="h-6 w-6"/>
                                </span>
                                <p class="text-sm font-medium text-ink">لا توجد نتائج مطابقة</p>
                                <p class="text-xs text-muted">جرّب تعديل الفلاتر أو إعادة ضبطها.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
                
            </table>
        </div>

        <div class="border-t border-line px-4 py-3">
            {{ $requests->links() }}
        </div>
    </section>
</div>