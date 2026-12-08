<div class="space-y-5" @if($running) wire:poll.2s @endif>

    {{-- رأس الصفحة --}}
    <div class="fade-up">
        <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">
            <x-icon name="upload" class="h-4 w-4"/>
            استيراد التقارير
        </p>
        <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">رفع الملف التفصيلي</h2>
        <p class="mt-1.5 max-w-2xl text-sm text-muted">ارفع الملف التفصيلي كاملًا (شيت «الإجمالي»، الصف 3 فما بعد). إعادة رفع نفس الملف آمنة ولا تكرر شيئًا.</p>
    </div>

    {{-- فورم الرفع --}}
    <div wire:ignore class="fade-up" style="--i:1">
        <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="card p-5 sm:p-6">
            @csrf

            @if(session('ok'))
                <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-sage-200 bg-sage-50 p-3 text-sm text-sage-800">
                    <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-sage-600"/>
                    {{ session('ok') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-clay-200 bg-clay-50 p-3 text-sm text-clay-700">
                    <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0"/>
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-3">
                <label class="group relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-line bg-canvas/40 px-4 py-8 text-center transition hover:border-sage-300 hover:bg-sage-50/60 md:col-span-1">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sage-100 text-sage-700 transition group-hover:scale-105">
                        <x-icon name="upload" class="h-6 w-6"/>
                    </span>
                    <span class="text-sm font-semibold text-ink">اختر ملف الإكسيل</span>
                    <span class="text-[11px] text-muted">xlsx أو xlsm — يُقرأ بالموضع</span>
                    <input type="file" name="file" accept=".xlsx,.xlsm" required
                           class="mt-1 block w-full text-xs text-muted file:me-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-sage-700 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-sage-800">
                </label>

                <div class="space-y-4 md:col-span-2">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="label">تاريخ التقرير</span>
                            <div class="relative">
                                <x-icon name="calendar" class="pointer-events-none absolute inset-y-0 right-3.5 my-auto h-4 w-4 text-sage-600"/>
                                <input type="date" name="report_date" value="{{ old('report_date', now()->toDateString()) }}" required class="input ps-10">
                            </div>
                        </label>

                        <div class="flex items-end">
                            <button type="submit" class="btn btn-primary w-full">
                                <x-icon name="upload" class="h-4 w-4"/>
                                رفع ومعالجة
                            </button>
                        </div>
                    </div>

                    <div class="rounded-xl border border-line bg-canvas/40 p-3.5 text-[12px] leading-relaxed text-muted">
                        <p class="mb-1 flex items-center gap-1.5 font-semibold text-ink">
                            <x-icon name="shield" class="h-4 w-4 text-sage-600"/>
                            تحقق قبل الكتابة
                        </p>
                        الأعمدة تُقرأ بالموضع، وأي اختلاف في الهيكل يرفض الملف قبل أي كتابة. الملف يُحذف بعد المعالجة ويبقى سجل الرفعة.
                    </div>
                </div>
            </div>

            @if(session('older_warning'))
                <label class="mt-4 flex items-start gap-2.5 rounded-xl border border-sand-200 bg-sand-50 p-3 text-sm text-sand-900">
                    <input type="checkbox" name="confirm_older" value="1" class="mt-1 accent-sand-600">
                    <span>{{ session('older_warning') }}</span>
                </label>
            @endif
        </form>
    </div>

    {{-- سجل الرفعات --}}
    <section class="fade-up card overflow-hidden" style="--i:2">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-100 text-sky-700">
                    <x-icon name="clock" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">سجل الرفعات</h3>
                    <p class="text-[11px] text-muted">حالة كل عملية رفع وملخص نتائجها</p>
                </div>
            </div>
            <span class="chip">{{ number_format($batches->count()) }} رفعة</span>
        </div>

        <div class="space-y-3 p-5">
            @forelse($batches as $b)
                @php
                    $badge = [
                        'queued' => ['في الانتظار', 'bg-canvas-2 text-muted', 'clock'],
                        'processing' => ['جارٍ المعالجة', 'bg-sky-100 text-sky-700', 'refresh'],
                        'done' => ['تم', 'bg-sage-100 text-sage-700', 'check'],
                        'failed' => ['فشل', 'bg-clay-100 text-clay-700', 'alert'],
                    ][$b->status];
                @endphp
                <div class="rounded-2xl border border-line bg-white p-4 transition-all duration-200 hover:border-sage-200 hover:shadow-soft">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-canvas-2 text-sage-700">
                                <x-icon name="document" class="h-5 w-5"/>
                            </span>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                    <span>#{{ $b->id }}</span>
                                    <span class="truncate">{{ $b->file_name }}</span>
                                </p>
                                <p class="mt-0.5 text-[11px] text-muted">
                                    تقرير {{ $b->report_date?->format('Y-m-d') }}
                                    · {{ $b->uploader?->name }}
                                    · {{ $b->created_at->format('Y-m-d H:i') }}
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badge[1] }}">
                            <x-icon :name="$badge[2]" class="h-3.5 w-3.5"/>
                            {{ $badge[0] }}
                        </span>
                    </div>

                    @if($b->status === 'done')
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                            @foreach([
                                ['إجمالي الصفوف', $b->rows_total, 'document'],
                                ['جديد', $b->rows_inserted, 'sparkles'],
                                ['محدّث', $b->rows_updated, 'refresh'],
                                ['تغيّر موقفه', $b->rows_status_changed, 'trend'],
                                ['غائب عن الملف', $b->rows_missing, 'inbox'],
                            ] as [$label, $value, $icon])
                                <div class="rounded-xl border border-line bg-canvas/40 px-3 py-2">
                                    <p class="flex items-center gap-1 text-[10px] text-muted"><x-icon :name="$icon" class="h-3.5 w-3.5"/>{{ $label }}</p>
                                    <p class="mt-0.5 text-sm font-bold tabular-nums text-ink">{{ number_format($value) }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($b->status === 'failed')
                        <p class="mt-3 rounded-xl border border-clay-200 bg-clay-50 px-3 py-2 text-sm text-clay-700">{{ $b->error }}</p>
                    @endif

                    @if($b->status === 'queued' && $b->created_at->lt(now()->subMinutes(2)))
                        <p class="mt-3 rounded-xl border border-sand-200 bg-sand-50 px-3 py-2 text-xs leading-relaxed text-sand-900">
                            ⚠ لم تبدأ المعالجة بعد رغم الانتظار — غالبًا عامل الطابور غير مشغّل. شغّله في نافذة طرفية:
                            <code dir="ltr" class="font-mono font-semibold">php artisan queue:work --memory=1024</code>
                        </p>
                    @endif

                    @foreach(($b->summary['errors'] ?? []) as $e)
                        <p class="mt-2 flex items-start gap-1.5 text-xs text-clay-700">• {{ $e }}</p>
                    @endforeach
                    @foreach(($b->summary['warnings'] ?? []) as $w)
                        <p class="mt-2 flex items-start gap-1.5 text-xs text-sand-800">⚠ {{ $w }}</p>
                    @endforeach
                </div>
            @empty
                <div class="grid place-items-center gap-2 py-12 text-center">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sage-50 text-sage-400">
                        <x-icon name="inbox" class="h-6 w-6"/>
                    </span>
                    <p class="text-sm font-medium text-ink">لا توجد رفعات بعد</p>
                    <p class="text-xs text-muted">ارفع أول ملف إكسيل لبدء المتابعة.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
