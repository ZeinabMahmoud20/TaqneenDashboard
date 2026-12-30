<div dir="rtl" class="space-y-4">
    @php($changed = $summary->sum('changed'))

    @if ($changed)
        <div role="alert" class="card flex items-center gap-2 px-4 py-3 text-sm">
            <span class="chip chip-sm bg-sand-50 text-sand-700">{{ $changed }} تنبيه</span>
            <span class="text-ink/80">طلبات جارية قرارها لم يعد «موافقة».</span>
        </div>
    @endif
    @if (session('ok'))
        <div role="status" class="card px-4 py-3 text-sm text-sage-700">{{ session('ok') }}</div>
    @endif

    <section class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right"><th>المركز</th><th>مستوفي</th><th>التعاقد: جاري</th><th>الإجمالي</th><th>تنبيهات</th></tr>
                </thead>
                <tbody>
                @foreach ($summary as $s)
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-ink">{{ $s->name ?? 'بدون مركز' }}</td>
                        <td class="tabular-nums text-muted">{{ $s->total - $s->contracting }}</td>
                        <td class="tabular-nums text-muted">{{ $s->contracting }}</td>
                        <td class="tabular-nums text-ink/80">{{ $s->total }}</td>
                        <td class="tabular-nums text-muted">{{ $s->changed }}</td>
                    </tr>
                @endforeach
                </tbody>
                   <tfoot>
                    <tr class="border-t-2 border-line bg-sage-50 font-bold text-ink">
                        <td class="whitespace-nowrap">الإجمالي</td>
                        <td class="tabular-nums">{{ $summary->sum('total') - $summary->sum('contracting') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('contracting') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('total') }}</td>
                        <td class="tabular-nums">{{ $summary->sum('changed') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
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
        <select wire:model.live="filter" class="rounded-lg border-line text-sm" aria-label="الحالة">
            <option value="">الكل</option>
            <option value="approved">مستوفي</option>
            <option value="contracting">التعاقد: جاري</option>
            <option value="changed">تغير قرارها</option>
        </select>
    </section>

    <section class="card flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
        <button type="button" class="chip" wire:click="selectPage(@js($requests->pluck('request_id')))">تحديد كل الصفحة</button>
        <button type="button" class="chip" wire:click="$set('selected', [])">إلغاء التحديد</button>
        <span class="tabular-nums text-muted">المحدد: {{ count($selected) }}</span>
        <select wire:model.live="bulkChoice" class="rounded-lg border-line text-sm" aria-label="التعديل الجماعي">
            <option value="">اختر الحالة</option>
            <option value="contracting">التعاقد: جاري</option>
            <option value="approved">مستوفي</option>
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
                    <th>رقم الطلب</th><th>مقدم الطلب</th><th>المركز</th><th>الشياخة</th><th>النشاط</th>
                    <th>الحالة</th><th>آخر تعديل</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($requests as $r)
                    <tr wire:key="contracting-{{ $r->request_id }}-{{ $r->history_id }}-{{ $r->choice }}">
                        <td><input type="checkbox" wire:model.live="selected" value="{{ $r->request_id }}" class="rounded border-line" aria-label="تحديد الطلب {{ $r->request_number }}"></td>
                        <td><a class="font-semibold text-sage-700 hover:underline" href="{{ route('requests.show', $r->request_id) }}" wire:navigate>{{ $r->request_number }}</a></td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->applicant_name }}</td>
                        <td class="whitespace-nowrap text-ink/80">{{ $r->center_name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->shiakha }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->activity }}</td>
                        <td class="whitespace-nowrap">
                            <select class="min-w-40 rounded-lg border-line text-[12px]" aria-label="حالة الطلب {{ $r->request_number }}"
                                    wire:change="choose({{ $r->request_id }}, $event.target.value)">
                                <option value="approved" @selected($r->choice === null)>مستوفي</option>
                                <option value="contracting" @selected($r->choice === 'contracting')>التعاقد: جاري</option>
                            </select>
                            @if ($r->decision !== 'موافقة')
                                <span class="chip chip-sm bg-sand-50 text-sand-700">القرار: {{ $r->decision ?: 'فارغ' }}</span>
                            @endif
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