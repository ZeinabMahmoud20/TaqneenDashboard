<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2a3d35">
    <title>{{ $title ?? 'لوحة المتابعة' }} — متابعة طلبات التقنين · قانون 168</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts
</head>
<body class="min-h-screen text-ink antialiased">
@php
    $user = auth()->user();
    $links = array_values(array_filter([
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'لوحة المتابعة', 'icon' => 'grid', 'show' => true, 'hint' => 'نظرة عامة'],
      //  ['route' => 'completion.index', 'match' => 'completion.*', 'label' => 'نسبة الإنجاز', 'icon' => 'chart', 'show' => true, 'hint' => 'رسم بياني لكل مركز'],
        ['route' => 'centers.progress', 'match' => 'centers.progress', 'label' => 'نسبة الإنجاز بالمراكز', 'icon' => 'chart', 'show' => true, 'hint' => 'مقارنة المراكز'],
        ['route' => 'requests.index', 'match' => 'requests.*', 'label' => 'التقارير والبيانات', 'icon' => 'document', 'show' => true, 'hint' => 'السجل التفصيلي'],
        ['route' => 'imports.index', 'match' => 'imports.*', 'label' => 'رفع الملف', 'icon' => 'upload', 'show' => $user->can('upload'), 'hint' => 'استيراد التقارير'],
        ['route' => 'payments.index', 'match' => 'payments.*', 'label' => 'رفع الرسوم', 'icon' => 'upload', 'show' => $user->can('upload'), 'hint' => 'سداد الطلبات'],
   //     ['route' => 'manual.edit', 'match' => 'manual.*', 'label' => 'الإدخال اليدوي', 'icon' => 'pencil', 'show' => $user->can('manual_entry'), 'hint' => 'أعمدة الشيت'],
        ['route' => 'inspection.index', 'match' => 'inspection.*', 'label' => 'تصنيف المعاينة', 'icon' => 'inbox', 'show' => true, 'hint' => 'مراكز / رفع مساحي'],
        ['route' => 'decision.index', 'match' => 'decision.*', 'label' => 'تصنيف البت', 'icon' => 'document', 'show' => true, 'hint' => 'إرجاء / متغيرات / تحت البت'],
        ['route' => 'contracting.index', 'match' => 'contracting.*', 'label' => 'التعاقد الجاري', 'icon' => 'pencil', 'show' => true, 'hint' => 'مستوفي / جاري'],
        ['route' => 'recovery.index', 'match' => 'recovery.*', 'label' => 'منتظر الاسترداد', 'icon' => 'pencil', 'show' => true, 'hint' => 'تحديد الطلبات'],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'المستخدمون', 'icon' => 'users', 'show' => $user->can('manage_users'), 'hint' => 'الصلاحيات'],
    ], fn ($l) => $l['show']));
@endphp

<div x-data="{ open: false }" @keydown.escape.window="open = false" x-effect="document.body.style.overflow = open ? 'hidden' : ''" class="min-h-screen lg:flex">

    {{-- طبقة التعتيم للجوال --}}
    <div x-show="open" x-cloak @click="open = false"
         x-transition.opacity.duration.200ms
         class="fixed inset-0 z-40 bg-ink/40 backdrop-blur-sm lg:hidden"></div>

    {{-- الشريط الجانبي --}}
    <aside x-cloak
           :class="open ? 'translate-x-0' : 'translate-x-full'"
           class="fixed inset-y-0 right-0 z-50 flex w-72 shrink-0 flex-col overflow-y-auto border-l border-white/5 bg-linear-to-b from-sage-950 via-sage-900 to-sage-800 text-sage-50 shadow-2xl transition-transform duration-300 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:shadow-none">

        {{-- الهوية --}}
        <div class="flex items-center gap-3 px-5 pb-5 pt-6">
            <div class="relative grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-linear-to-br from-sand-300 to-sand-500 text-sage-950 shadow-lg">
                <x-icon name="sparkles" class="h-6 w-6"/>
                <span class="absolute -inset-1 -z-10 rounded-2xl bg-sand-400/20 blur-lg"></span>
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold leading-tight">متابعة طلبات التقنين</p>
                <p class="mt-0.5 text-[11px] font-medium tracking-wide text-sand-200/80">قانون 168 · لوحة التحكم</p>
            </div>
            <button @click="open = false" class="ms-auto rounded-lg p-1.5 text-sage-200/70 hover:bg-white/5 hover:text-white lg:hidden" aria-label="إغلاق القائمة">
                <x-icon name="close" class="h-5 w-5"/>
            </button>
        </div>

        <div class="mx-5 h-px bg-white/10"></div>

        {{-- التنقل --}}
        <nav class="mt-4 flex-1 space-y-1 px-3">
            <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.22em] text-sage-300/50">القائمة الرئيسية</p>
            @foreach($links as $link)
                @php
                    $active = request()->routeIs($link['match']);
                @endphp
                <a href="{{ route($link['route']) }}" wire:navigate
                   class="group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200 {{ $active ? 'bg-white/10 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.08)]' : 'text-sage-100/70 hover:bg-white/5 hover:text-white' }}">
                    <span class="absolute inset-y-2 left-0 w-1 rounded-full bg-sand-300 transition-opacity duration-200 {{ $active ? 'opacity-100' : 'opacity-0 group-hover:opacity-40' }}"></span>
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors {{ $active ? 'bg-sand-300/20 text-sand-200' : 'bg-white/5 text-sage-200/80 group-hover:text-sand-200' }}">
                        <x-icon :name="$link['icon']" class="h-[18px] w-[18px]"/>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate">{{ $link['label'] }}</span>
                        <span class="block truncate text-[10px] font-normal text-sage-300/60">{{ $link['hint'] }}</span>
                    </span>
                </a>
            @endforeach
        </nav>

        {{-- المستخدم --}}
        <div class="mt-6 border-t border-white/10 p-4">
            <div class="rounded-2xl bg-white/[0.06] p-3 ring-1 ring-white/5">
                <div class="flex items-center gap-3">
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-linear-to-br from-sage-300 to-sage-500 text-sm font-bold text-sage-950">
                        {{ mb_substr($user->name, 0, 1) }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                        <p class="truncate text-[11px] text-sage-200/70">{{ $user->role->label() }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl border border-white/10 px-3 py-2 text-xs font-semibold text-sage-100/80 transition hover:border-white/20 hover:bg-white/10 hover:text-white">
                        <x-icon name="logout" class="h-4 w-4"/>
                        تسجيل الخروج
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- المحتوى --}}
    <div class="flex min-h-screen min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 border-b border-line/70 bg-canvas/80 backdrop-blur-xl">
            <div class="mx-auto flex w-full max-w-[1500px] items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <button @click="open = true" class="btn btn-ghost h-10 w-10 rounded-xl! px-0! lg:hidden" aria-label="فتح القائمة">
                    <x-icon name="menu" class="h-5 w-5"/>
                </button>

                <div class="min-w-0 flex-1">
                    <p class="hidden text-[10px] font-semibold uppercase tracking-[0.22em] text-sage-600/70 sm:block">متابعة طلبات التقنين · قانون 168</p>
                    <h1 class="truncate text-lg font-bold leading-tight text-ink">{{ $title ?? 'لوحة المتابعة' }}</h1>
                </div>

                <div class="flex items-center gap-2">
                    <span class="hidden items-center gap-2 rounded-full border border-line bg-white/70 px-3 py-1.5 text-xs font-medium text-muted shadow-sm sm:inline-flex">
                        <x-icon name="calendar" class="h-4 w-4 text-sage-600"/>
                        {{ now()->format('Y-m-d') }}
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-sage-200 bg-sage-50 px-3 py-1.5 text-xs font-semibold text-sage-700">
                        <span class="dot bg-sage-500 shadow-[0_0_0_3px_rgb(90_139_122/0.18)]"></span>
                        متصل
                    </span>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 pb-14 pt-6 sm:px-6 lg:px-8">
            <div class="page-enter mx-auto w-full max-w-[1500px]">
                {{ $slot }}
            </div>
        </main>
    </div>
</div>
</body>
</html>
