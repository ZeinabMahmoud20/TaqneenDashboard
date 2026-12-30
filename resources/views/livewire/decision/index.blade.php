<div dir="rtl" class="space-y-4">
    @php($missing = $summary->sum('unclassified'))

    <div class="fade-up card flex items-center gap-2 px-4 py-3 text-sm" style="--i:0">
        <span class="chip chip-sm {{ $missing ? 'bg-sand-50 text-sand-700' : 'bg-sage-100 text-sage-700' }}">{{ $missing ? $missing.' غير مصنف' : 'مكتمل' }}</span>
        <span class="text-ink/80">{{ $missing ? 'مجموع التصنيفات لا يساوي منتظر البت بالموقف.' : 'كل طلبات البت مصنفة.' }}</span>
        @if (session('ok'))
            <span class="text-sage-700">{{ session('ok') }}</span>
        @endif
    </div>

    <section class="fade-up card overflow-hidden" style="--i:1">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th>المركز</th>
                    @foreach ($choices as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    <th>منتظر البت</th>
                    <th>غير مصنف</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($summary as $s)
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-ink">{{ $s->name ?? 'بدون مركز' }}</td>
                        <td class="tabular-nums text-muted">{{ $s->deferred }}</td>
                        <td class="tabular-nums text-muted">{{ $s->changes }}</td>
                        <td class="tabular-nums text-muted">{{ $s->under_decision }}</td>
                        <td class="tabular-nums text-ink/80">{{ $s->total }}</td>
                        <td><span class="chip chip-sm tabular-nums {{ $s->unclassified ? 'bg-sand-50 text-sand-700' : 'bg-sage-100 text-sage-700' }}">{{ $s->unclassified }}</span></td>
                    </tr>
                @endforeach
                </tbody>
                                <tfoot>
                    <tr class="border-t-2 border-line bg-sage-50 font-bold text-ink">
                        <td class="whitespace-nowrap">الإجمالي</td>
                        <td class="tabular-nums">{{ $summary->sum('deferred') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('changes') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('under_decision') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('total') }}</td>
                        <td>
                            @php($unclassified = $summary->sum('unclassified'))
                            <span class="chip chip-sm tabular-nums {{ $unclassified ? 'bg-sand-50 text-sand-700' : 'bg-sage-100 text-sage-700' }}">{{ $unclassified }}</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="fade-up card flex flex-wrap items-center gap-4 px-4 py-3" style="--i:2">
        <input type="search" wire:model.live.debounce.400ms="search" inputmode="numeric"
               class="rounded-lg border-line text-sm" placeholder="بحث برقم الطلب" aria-label="بحث برقم الطلب">
        <select wire:model.live="center" class="rounded-lg border-line text-sm" aria-label="المركز">
            <option value="">كل المراكز</option>
            @foreach ($centers as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="choiceFilter" class="rounded-lg border-line text-sm" aria-label="التصنيف">
            <option value="">الكل</option>
            @foreach ($choices as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
            <option value="none">غير مصنف</option>
        </select>
    </section>

    <section class="fade-up card flex flex-wrap items-center gap-3 px-4 py-3 text-sm" style="--i:3">
        <button type="button" class="chip" wire:click="selectPage(@js($requests->pluck('request_id')))">تحديد كل الصفحة</button>
        <button type="button" class="chip" wire:click="$set('selected', [])">إلغاء التحديد</button>
        <span class="tabular-nums text-muted">المحدد: {{ count($selected) }}</span>
        <select wire:model.live="bulkChoice" class="rounded-lg border-line text-sm" aria-label="التصنيف الجماعي">
            <option value="">اختر التصنيف</option>
            @foreach ($choices as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <button type="button" class="rounded-lg bg-sage-700 px-4 py-2 font-semibold text-white disabled:opacity-40"
                wire:click="applyBulk" wire:loading.attr="disabled"
                wire:confirm="تأكيد تصنيف الطلبات المحددة؟"
                @disabled(! $selected || $bulkChoice === '')>تصنيف المحدد</button>
    </section>

    <section class="fade-up card overflow-hidden" style="--i:4">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th><span class="sr-only">تحديد</span></th>
                    <th>رقم الطلب</th>
                    <th>مقدم الطلب</th>
                    <th>المركز</th>
                    <th>الشياخة</th>
                    <th>النشاط</th>
                    <th>حالة البت</th>
                    <th>آخر تعديل</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($requests as $r)
                    <tr wire:key="decision-{{ $r->request_id }}-{{ $r->history_id }}-{{ $r->choice }}">
                        <td><input type="checkbox" wire:model.live="selected" value="{{ $r->request_id }}" class="rounded border-line" aria-label="تحديد الطلب {{ $r->request_number }}"></td>
                        <td><a class="font-semibold text-sage-700 hover:underline" href="{{ route('requests.show', $r->request_id) }}" wire:navigate>{{ $r->request_number }}</a></td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->applicant_name }}</td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->center_name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->shiakha }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->activity }}</td>
                        <td>
                            <select class="min-w-40 rounded-lg border-line text-[12px]" aria-label="حالة البت للطلب {{ $r->request_number }}"
                                    wire:change="choose({{ $r->request_id }}, $event.target.value)">
                                <option value="">اختر</option>
                                @foreach ($choices as $key => $label)
                                    <option value="{{ $key }}" @selected($r->choice === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="whitespace-nowrap text-[12px] text-muted">{{ $r->user_name ?? '—' }} <span dir="ltr">{{ $r->chosen_at }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-14 text-center text-sm text-muted">لا توجد نتائج مطابقة</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-line px-4 py-3">{{ $requests->links() }}</div>
    </section>
</div>