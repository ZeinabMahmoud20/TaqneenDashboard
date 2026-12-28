<div dir="rtl" class="space-y-4">
    @if (session('ok'))
        <div role="status" class="card px-4 py-3 text-sm text-sage-700">{{ session('ok') }}</div>
    @endif

    <section class="card flex flex-wrap items-center gap-2 px-4 py-3">
        <span class="chip bg-sage-100 text-sage-700">الإجمالي: {{ $summary->sum('total') }}</span>
        @foreach ($summary as $s)
            <span class="chip">{{ $s->name ?? 'بدون مركز' }}: {{ $s->total }}</span>
        @endforeach
    </section>

    <section class="card flex flex-wrap items-center gap-4 px-4 py-3">
        <input type="search" wire:model.live.debounce.400ms="search" inputmode="numeric"
               class="rounded-lg border-line text-sm" placeholder="بحث برقم الطلب" aria-label="بحث برقم الطلب">
        <select wire:model.live="center" class="rounded-lg border-line text-sm" aria-label="المركز">
            <option value="">كل المراكز</option>
            @foreach ($centers as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="filter" class="rounded-lg border-line text-sm" aria-label="الاسترداد">
            <option value="">الكل</option>
            <option value="1">منتظر الاسترداد</option>
            <option value="0">غير محدد</option>
        </select>
    </section>

    <section class="card flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
        <button type="button" class="chip" wire:click="selectPage(@js($requests->pluck('request_id')))">تحديد كل الصفحة</button>
        <button type="button" class="chip" wire:click="$set('selected', [])">إلغاء التحديد</button>
        <span class="tabular-nums text-muted">المحدد: {{ count($selected) }}</span>
        <select wire:model.live="bulkChoice" class="rounded-lg border-line text-sm" aria-label="التعديل الجماعي">
            <option value="">اختر</option>
            <option value="1">منتظر الاسترداد</option>
            <option value="0">إلغاء الانتظار</option>
        </select>
        <button type="button" class="rounded-lg bg-sage-700 px-4 py-2 font-semibold text-white disabled:opacity-40"
                wire:click="applyBulk" wire:loading.attr="disabled" wire:confirm="تأكيد تعديل الطلبات المحددة؟"
                @disabled(! $selected || $bulkChoice === '')>تعديل المحدد</button>
    </section>

    <section class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th><span class="sr-only">تحديد</span></th>
                    <th>رقم الطلب</th><th>مقدم الطلب</th><th>المركز</th><th>الشياخة</th><th>الموقف</th>
                    <th>الاسترداد</th><th>آخر تعديل</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($requests as $r)
                    <tr wire:key="recovery-{{ $r->request_id }}-{{ $r->history_id }}-{{ $r->is_waiting }}">
                        <td><input type="checkbox" wire:model.live="selected" value="{{ $r->request_id }}" class="rounded border-line" aria-label="تحديد الطلب {{ $r->request_number }}"></td>
                        <td><a class="font-semibold text-sage-700 hover:underline" href="{{ route('requests.show', $r->request_id) }}" wire:navigate>{{ $r->request_number }}</a></td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->applicant_name }}</td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->center_name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->shiakha }}</td>
                        <td class="whitespace-nowrap text-[12px] text-ink/80">{{ $r->status_name }}</td>
                        <td>
                            <select class="min-w-40 rounded-lg border-line text-[12px]" aria-label="استرداد الطلب {{ $r->request_number }}"
                                    wire:change="choose({{ $r->request_id }}, $event.target.value)">
                                <option value="0" @selected(! $r->is_waiting)>—</option>
                                <option value="1" @selected($r->is_waiting)>منتظر الاسترداد</option>
                            </select>
                        </td>
                        <td class="whitespace-nowrap text-[12px] text-muted">{{ $r->user_name ?? '—' }} <span dir="ltr">{{ $r->marked_at }}</span></td>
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