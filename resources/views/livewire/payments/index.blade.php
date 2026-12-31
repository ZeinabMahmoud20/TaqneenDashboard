<div class="space-y-5" @if($running) wire:poll.2s @endif>
    <div class="fade-up">
        <h2 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">رفع ملف الرسوم</h2>
        <p class="mt-1.5 text-sm text-muted">شيت «كل الأذونات». إعادة رفع نفس الملف لا تكرر السطور.</p>
    </div>

    <div wire:ignore class="fade-up" style="--i:1">
        <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="card p-5 sm:p-6">
            @csrf
            @if(session('ok'))
                <div class="mb-4 rounded-xl border border-sage-200 bg-sage-50 p-3 text-sm text-sage-800">{{ session('ok') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-clay-200 bg-clay-50 p-3 text-sm text-clay-700">{{ $errors->first() }}</div>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                <input type="file" name="file" accept=".xlsx,.xlsm" required
                       class="block flex-1 text-xs text-muted file:me-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-sage-700 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                <button type="submit" class="btn btn-primary">
                    <x-icon name="upload" class="h-4 w-4"/> رفع ومعالجة
                </button>
            </div>
        </form>
    </div>

    <section class="fade-up card overflow-hidden" style="--i:2">
        <div class="card-head">
            <h3 class="text-sm font-bold text-ink">سجل الرفعات</h3>
            <span class="chip">{{ $batches->count() }} رفعة</span>
        </div>

        <div class="space-y-3 p-5">
            @forelse($batches as $b)
                <div class="rounded-2xl border border-line bg-white p-4">
                    <p class="text-sm font-semibold text-ink">#{{ $b->id }} · {{ $b->file_name }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">
                        {{ $b->uploader?->name }} · {{ $b->created_at->format('Y-m-d H:i') }}
                        · {{ ['queued' => 'في الانتظار', 'processing' => 'جارٍ المعالجة', 'done' => 'تم', 'failed' => 'فشل'][$b->status] }}
                    </p>

                    @if($b->status === 'done')
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-5">
                            @foreach([
                                'إجمالي الصفوف' => $b->rows_total,
                                'جديد' => $b->rows_inserted,
                                'محدّث' => $b->rows_updated,
                                'بدون تغيير' => $b->rows_unchanged,
                                'مرفوض' => $b->rows_rejected,
                            ] as $label => $value)
                                <div class="rounded-xl border border-line bg-canvas/40 px-3 py-2">
                                    <p class="text-[10px] text-muted">{{ $label }}</p>
                                    <p class="text-sm font-bold tabular-nums text-ink">{{ number_format($value) }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($b->status === 'failed')
                        <p class="mt-3 rounded-xl border border-clay-200 bg-clay-50 px-3 py-2 text-sm text-clay-700">{{ $b->error }}</p>
                    @endif

                    @if($b->status === 'queued' && $b->created_at->lt(now()->subMinutes(2)))
                        <p class="mt-3 text-xs text-sand-900">⚠ شغّل عامل الطابور: <code dir="ltr">php artisan queue:work</code></p>
                    @endif

                    @foreach(($b->summary['warnings'] ?? []) as $w)
                        <p class="mt-2 text-xs text-sand-800">⚠ {{ $w }}</p>
                    @endforeach

                    @if($errorsList = $b->summary['errors'] ?? [])
                        <div class="mt-2 max-h-48 overflow-y-auto">
                            @foreach($errorsList as $e)
                                <p class="text-xs text-clay-700">• {{ $e }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p class="py-8 text-center text-sm text-muted">لا توجد رفعات بعد</p>
            @endforelse
        </div>
    </section>
</div>
