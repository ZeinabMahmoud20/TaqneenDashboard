@php
    $dateFilters = \App\Models\TaqninRequest::DATE_FILTERS;

    $activeFilters = collect([
        $search !== '' ? 'بحث' : null,
        $center_id !== '' ? 'مركز' : null,
        $stage_id !== '' ? 'مرحلة' : null,
        $status_id !== '' ? 'موقف' : null,
        $compliance !== '' ? 'استيفاء' : null,
        $activity !== '' ? 'نشاط' : null,
    ])->filter()->count();

    foreach (array_keys($dateFilters) as $key) {
        if ($this->{$key.'_from'} !== '' || $this->{$key.'_to'} !== '') {
            $activeFilters++;
        }
    }

    $columnsCount = ($showSensitive ? 11 : 8) + count($dateFilters);
@endphp

<div class="space-y-5">

    {{-- رأس الصفحة --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="fade-up">
            <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">
                <x-icon name="document" class="h-4 w-4"/>
                السجل التفصيلي
            </p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">الطلبات</h2>
            <p class="mt-1.5 text-sm text-muted">ابحث وفلتر في جميع طلبات التقنين، ثم افتح الطلب لعرض تفاصيله الكاملة.</p>
        </div>

        <div class="fade-up flex flex-wrap items-center gap-2" style="--i:1">
            <span class="chip">
                <x-icon name="filter" class="h-4 w-4 text-sage-600"/>
                <b class="font-semibold text-ink">{{ number_format($requests->total()) }}</b> نتيجة
            </span>
            @can('export')
                <a class="btn btn-primary" href="{{ route('requests.export', $this->filters()) }}">
                    <x-icon name="download" class="h-4 w-4"/>
                    تصدير النتائج
                </a>
            @endcan
        </div>
    </div>

    {{-- الفلاتر --}}
    <section class="fade-up card p-4 sm:p-5" style="--i:2">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <p class="section-title">
                <x-icon name="filter" class="h-4 w-4 text-sage-600"/>
                تصفية النتائج
            </p>
            @if($activeFilters > 0)
                <div class="flex items-center gap-2">
                    <span class="chip chip-sm bg-sage-100 text-sage-700">{{ $activeFilters }} فلتر مفعّل</span>
                    <button wire:click="resetFilters" class="btn btn-ghost px-3! py-1.5! text-xs">
                        <x-icon name="close" class="h-3.5 w-3.5"/>
                        إعادة الضبط
                    </button>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div>
                <span class="label">رقم الطلب</span>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 right-3.5 my-auto h-4 w-4 text-muted/60"/>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="ابحث برقم الطلب…" class="input ps-10">
                </div>
            </div>

            <label class="block">
                <span class="label">المركز</span>
                <select wire:model.live="center_id" class="input">
                    <option value="">كل المراكز</option>
                    @foreach($centers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    <option value="none">بدون مركز</option>
                </select>
            </label>

            <label class="block">
                <span class="label">المرحلة</span>
                <select wire:model.live="stage_id" class="input">
                    <option value="">كل المراحل</option>
                    @foreach($stages as $s)<option value="{{ $s->id }}">{{ $s->name_ar }}</option>@endforeach
                </select>
            </label>

            <label class="block">
                <span class="label">الموقف</span>
                <select wire:model.live="status_id" class="input">
                    <option value="">كل المواقف</option>
                    @foreach($statuses as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </label>

            <label class="block">
                <span class="label">حالة الاستيفاء</span>
                <select wire:model.live="compliance" class="input">
                    <option value="">كل حالات الاستيفاء</option>
                    @foreach($complianceOptions as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    <option value="none">لم يتم الرد</option>
                </select>
            </label>

            <label class="block">
                <span class="label">النشاط</span>
                <select wire:model.live="activity" class="input">
                    <option value="">كل الأنشطة</option>
                    <option value="مبانى">مبانى</option>
                    <option value="زراعى">زراعى</option>
                </select>
            </label>
        </div>

        {{-- فلاتر التواريخ (من / إلى) --}}
        <div class="mt-4 grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($dateFilters as $key => [$column, $title])
                <fieldset wire:key="date-filter-{{ $key }}">
                    <legend class="label">{{ $title }}</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block">
                            <span class="text-[11px] text-muted">من</span>
                            <input type="date" wire:model.live="{{ $key }}_from" class="input">
                        </label>
                        <label class="block">
                            <span class="text-[11px] text-muted">إلى</span>
                            <input type="date" wire:model.live="{{ $key }}_to" class="input">
                        </label>
                    </div>
                </fieldset>
            @endforeach
        </div>
    </section>

    {{-- الجدول --}}
    <section class="fade-up card overflow-hidden" style="--i:3">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th>رقم الطلب</th>
                    @if($showSensitive)
                        <th>مقدم الطلب</th>
                        <th>الرقم القومي</th>
                        <th>الموبايل</th>
                    @endif
                    <th>المركز</th>
                    <th>الشياخة</th>
                    <th>النشاط</th>
                    <th>المرحلة</th>
                    <th>الموقف</th>
                    <th>الاستيفاء</th>
                    @foreach($dateFilters as [$column, $title])
                        <th class="whitespace-nowrap">{{ $title }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @forelse($requests as $r)
                    <tr class="group" wire:key="request-{{ $r->id }}">
                        <td>
                            <a class="inline-flex items-center gap-1.5 font-semibold text-sage-700 transition hover:text-sage-900 hover:underline" href="{{ route('requests.show', $r) }}" wire:navigate>
                                {{ $r->request_number }}
                                <x-icon name="chevron" class="h-3.5 w-3.5 -rotate-90 text-sage-400 opacity-0 transition group-hover:opacity-100"/>
                            </a>
                        </td>
                        @if($showSensitive)
                            <td class="whitespace-nowrap text-ink/80">{{ $r->applicant_name }}</td>
                            <td class="whitespace-nowrap tabular-nums text-muted" dir="ltr">{{ $r->national_id }}</td>
                            <td class="whitespace-nowrap tabular-nums text-muted" dir="ltr">{{ $r->mobile }}</td>
                        @endif
                        <td class="whitespace-nowrap text-ink/80">{{ $r->center?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $r->shiakha }}</td>
                        <td class="whitespace-nowrap">
                            <span class="chip chip-sm {{ $r->activity === 'مبانى' ? 'bg-sky-100 text-sky-700' : 'bg-sage-100 text-sage-700' }}">{{ $r->activity }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="chip chip-sm bg-sand-50 text-sand-700">{{ $r->status->stage->name_ar }}</span>
                        </td>
                        <td class="whitespace-nowrap text-[12px] text-ink/80">{{ $r->status->name }}</td>
                        <td class="whitespace-nowrap text-[12px] {{ $r->compliance ? 'text-ink/80' : 'text-muted/70' }}">
                            {{ $r->compliance?->name ?? '—' }}
                        </td>
                        @foreach($dateFilters as [$column])
                            <td class="whitespace-nowrap tabular-nums text-muted">{{ $r->{$column}?->format('Y-m-d') ?? '—' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $columnsCount }}">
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