<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#16251f">
    <title>تسجيل الدخول — متابعة طلبات التقنين · قانون 168</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
<div class="grid min-h-screen lg:grid-cols-2">

    {{-- لوحة الهوية --}}
    <aside class="relative hidden overflow-hidden bg-linear-to-br from-sage-950 via-sage-900 to-sage-800 p-12 text-sage-50 lg:flex lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute inset-0">
            <span class="animate-float absolute -right-16 -top-16 h-72 w-72 rounded-full bg-sage-500/20 blur-3xl"></span>
            <span class="animate-float absolute -left-20 top-1/3 h-64 w-64 rounded-full bg-sand-400/20 blur-3xl" style="animation-delay:-3s"></span>
            <span class="animate-float absolute bottom-0 right-1/3 h-72 w-72 rounded-full bg-sky-400/15 blur-3xl" style="animation-delay:-6s"></span>
            <span class="absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 28px 28px;"></span>
        </div>

        <div class="relative flex items-center gap-3">
            <div class="grid h-12 w-12 place-items-center rounded-2xl bg-linear-to-br from-sand-300 to-sand-500 text-sage-950 shadow-lg">
                <x-icon name="sparkles" class="h-6 w-6"/>
            </div>
            <div>
                <p class="text-sm font-bold">متابعة طلبات التقنين</p>
                <p class="text-[11px] tracking-wide text-sand-200/80">قانون 168 · لوحة التحكم</p>
            </div>
        </div>

        <div class="relative max-w-md">
            <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] font-semibold text-sand-200">
                <span class="dot bg-sand-300"></span>
                منصة متابعة متكاملة
            </p>
            <h2 class="text-3xl font-bold leading-snug">كل طلبات التقنين،<br>في لوحة واحدة هادئة وواضحة.</h2>
            <p class="mt-4 text-sm leading-relaxed text-sage-200/80">
                تابع مواقف الطلبات موزّعة على المراكز والمراحل، راقب التغيّرات بعد كل رفعة، واعرف نسبة الإنجاز لحظة بلحظة.
            </p>

            <ul class="mt-8 space-y-3 text-sm">
                @foreach([
                    ['trend', 'اتجاه زمني للمراحل وتوزيع دقيق للمواقف'],
                    ['shield', 'صلاحيات واضحة للبيانات الحساسة وسجل تدقيق'],
                    ['upload', 'استيراد آمن يتم التحقق منه قبل الكتابة'],
                ] as [$icon, $text])
                    <li class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 px-3.5 py-2.5">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-sand-300/15 text-sand-200">
                            <x-icon :name="$icon" class="h-4 w-4"/>
                        </span>
                        <span class="text-sage-100/90">{{ $text }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="relative text-[11px] text-sage-300/60">© {{ now()->year }} — جميع الحقوق محفوظة.</p>
    </aside>

    {{-- الفورم --}}
    <main class="flex items-center justify-center px-5 py-12 sm:px-8">
        <div class="w-full max-w-md">
            {{-- الهوية على الجوال --}}
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="grid h-11 w-11 place-items-center rounded-2xl bg-linear-to-br from-sand-300 to-sand-500 text-sage-950 shadow-lg">
                    <x-icon name="sparkles" class="h-6 w-6"/>
                </div>
                <div>
                    <p class="text-sm font-bold">متابعة طلبات التقنين</p>
                    <p class="text-[11px] text-muted">قانون 168 · لوحة التحكم</p>
                </div>
            </div>

            <div class="fade-up">
                <h1 class="text-2xl font-bold tracking-tight text-ink">مرحبًا بعودتك 👋</h1>
                <p class="mt-1.5 text-sm text-muted">سجّل الدخول للمتابعة إلى لوحة التحكم.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="fade-up card mt-6 space-y-4 p-6 sm:p-7" style="--i:1">
                @csrf

                @error('email')
                    <div class="flex items-start gap-2.5 rounded-xl border border-clay-200 bg-clay-50 p-3 text-sm text-clay-700">
                        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0"/>
                        {{ $message }}
                    </div>
                @enderror

                <label class="block">
                    <span class="label">البريد الإلكتروني</span>
                    <div class="relative">
                        <x-icon name="mail" class="pointer-events-none absolute inset-y-0 right-3.5 my-auto h-4 w-4 text-muted/60"/>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr"
                               placeholder="name@example.com" class="input ps-11 text-left">
                    </div>
                </label>

                <label class="block">
                    <span class="label">كلمة المرور</span>
                    <div class="relative">
                        <x-icon name="lock" class="pointer-events-none absolute inset-y-0 right-3.5 my-auto h-4 w-4 text-muted/60"/>
                        <input type="password" name="password" required dir="ltr" placeholder="••••••••" class="input ps-11 text-left">
                    </div>
                </label>

                <label class="flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-line text-sage-600 accent-sage-600">
                    تذكّرني على هذا الجهاز
                </label>

                <button class="btn btn-primary w-full py-3!">
                    <x-icon name="logout" class="h-4 w-4 rotate-180"/>
                    دخول إلى اللوحة
                </button>
            </form>

            <p class="mt-6 text-center text-[11px] text-muted">
                بالدخول أنت توافق على سياسة الاستخدام وحماية البيانات.
            </p>
        </div>
    </main>
</div>
</body>
</html>
