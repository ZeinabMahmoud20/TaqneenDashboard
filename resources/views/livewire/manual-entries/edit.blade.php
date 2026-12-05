<div class="space-y-5">

    {{-- رأس الصفحة --}}
    <div class="fade-up">
        <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">
            <x-icon name="pencil" class="h-4 w-4"/>
            أعمدة الشيت
        </p>
        <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">الإدخال اليدوي</h2>
        <p class="mt-1.5 max-w-2xl text-sm text-muted">هذه الأعمدة ليس لها مقابل في الملف التفصيلي. تستخدم اللوحة آخر إدخال لكل مركز، وكل إدخال يُحفظ بتاريخه.</p>
    </div>

    {{-- ملاحظة حسابية --}}
    <div class="fade-up flex items-start gap-2.5 rounded-2xl border border-sky-200 bg-sky-50/70 p-4 text-sm text-sky-700" style="--i:1">
        <x-icon name="sparkles" class="mt-0.5 h-5 w-5 shrink-0"/>
        <p>
            عمود «منتظر المعاينة بالمنظومة» = F + G، و«مرسل للمساحة العسكرية» يُحسب تلقائيًا بمعادلة الشيت.
        </p>
    </div>

    @if(session('ok'))
        <div class="fade-up flex items-start gap-2.5 rounded-2xl border border-sage-200 bg-sage-50 p-4 text-sm text-sage-800" style="--i:2">
            <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-sage-600"/>
            {{ session('ok') }}
        </div>
    @endif

    @if($negatives)
        <div class="fade-up flex items-start gap-2.5 rounded-2xl border border-clay-200 bg-clay-50 p-4 text-sm text-clay-700" style="--i:2">
            <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0"/>
            <p>
                «مرسل للمساحة العسكرية» سالب في: <b class="font-semibold">{{ implode('، ', $negatives) }}</b>. المدخلات أكبر من المتاح، راجعها.
            </p>
        </div>
    @endif

    @if($errors->any())
        <div class="fade-up flex items-start gap-2.5 rounded-2xl border border-clay-200 bg-clay-50 p-4 text-sm text-clay-700" style="--i:2">
            <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0"/>
            {{ $errors->first() }}
        </div>
    @endif

    {{-- الفورم --}}
    <form wire:submit="save" class="fade-up card overflow-hidden" style="--i:3">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sage-100 text-sage-700">
                    <x-icon name="calendar" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">قيم المراكز</h3>
                    <p class="text-[11px] text-muted">أدخل الأعداد لكل مركز ثم احفظ.</p>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-muted">
                تاريخ الإدخال
                <input type="date" wire:model.live="entry_date" class="input w-auto! py-2!">
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="table-pro min-w-full text-center">
                <thead>
                <tr>
                    <th class="sticky right-0 z-10 bg-canvas! text-right">المركز</th>
                    @foreach($fields as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @foreach($centers as $c)
                    <tr>
                        <td class="sticky right-0 z-10 bg-white! text-right font-semibold text-ink">{{ $c->name }}</td>
                        @foreach(array_keys($fields) as $f)
                            <td class="px-1.5 py-2">
                                <input type="number" min="0" step="1" wire:model="rows.{{ $c->id }}.{{ $f }}"
                                       class="w-24 rounded-lg border border-line bg-white px-2 py-1.5 text-center text-sm tabular-nums text-ink outline-none transition focus:border-sage-400 focus:ring-4 focus:ring-sage-500/10">
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-canvas/40 px-5 py-4">
            <p class="text-[11px] text-muted">الحفظ يُسجَّل باسمك وتاريخ الإدخال المحدد.</p>
            <button class="btn btn-primary">
                <x-icon name="check" class="h-4 w-4"/>
                حفظ الإدخال
            </button>
        </div>
    </form>
</div>
