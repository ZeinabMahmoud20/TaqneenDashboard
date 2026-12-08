# متابعة طلبات التقنين (قانون 168) — دليل التشغيل على Laragon / Windows

هذه الحزمة هي **طبقة التطبيق** (migrations, models, import, Livewire, views, tests) تُنسخ فوق مشروع Laravel جديد.
**لم تُشغَّل على PHP/MySQL فعليًا** (بيئة البناء بلا PHP)، فأول تشغيل عندك هو الاختبار الحقيقي. أرسل لي أي خطأ يظهر وأصلحه.

## المتطلبات
Laragon بـ PHP ‏8.2+ و MySQL ‏8 (الـ views و upsert تعتمد عليه)، Composer، Node.js.
فعّل في php.ini: `extension=zip` و`gd` و`mbstring` و`intl` (غالبًا مفعّلة في Laragon).

## الخطوات
```bash
# 1) مشروع جديد (اختر: بدون starter kit / PHPUnit / MySQL)
composer create-project laravel/laravel taqnin
cd taqnin

# 2) الحزم
composer require livewire/livewire maatwebsite/excel

# 3) انسخ محتويات هذه الحزمة فوق المشروع (استبدل الملفات الموجودة):
#    app/  database/  resources/  routes/web.php  tests/  phpunit.xml

# 4) .env
#    DB_CONNECTION=mysql  DB_DATABASE=taqnin_168  DB_USERNAME=root  DB_PASSWORD=
#    APP_LOCALE=ar   APP_FALLBACK_LOCALE=ar
#    QUEUE_CONNECTION=database      (أو sync لو لا تريد تشغيل worker)
#  و في config/app.php:  'timezone' => 'Africa/Cairo',

# 5) أنشئ قاعدة taqnin_168 (و taqnin_168_test للاختبارات) ثم:
php artisan migrate
php artisan db:seed            # المراكز والمراحل والمواقف (من taqnin_168.sql)
php artisan taqnin:make-admin you@example.com    # يسأل عن كلمة المرور

# 6) الواجهة
npm install && npm run build   # (أثناء التطوير: npm run dev)

# 7) التشغيل
php artisan serve
php artisan queue:work --memory=1024    # لازم يعمل في نافذة ثانية لو QUEUE_CONNECTION=database
#    (أو شغّل الكل معًا: composer dev)
#    لا تنسَ الحد --memory: الافتراضي 128MB يتجاوزه الاستيراد فيتوقف العامل بصمت
#    وتظل الرفعات الجديدة «في الانتظار».
```

> **للإنتاج على Windows Server + IIS** (تشغيل العامل كخدمة تلقائية تبدأ مع السيرفر):
> راجع `deploy/windows/README.md` والسكربت `deploy/windows/install-queue-service.ps1`.

## الاختبار
`php artisan test` — يستورد ملف 2026-11-30 (موجود في `tests/fixtures`) ويتحقق من: 2568 طلب، توزيع المراحل،
إعادة الرفع لا تكرر شيئًا، تسجيل تغيّر الموقف، ورفض الملف ذي الهيكل الخاطئ.

## ملاحظات
- `row_hash` عمود إضافي في `requests` (غير موجود في SQL الأصلي) لاكتشاف التغيّر وضمان idempotency.
- `authorization_text` و`inspection_notes` من نوع TEXT بدل VARCHAR لتجنب فشل الاستيراد بسبب الطول.
- الأدوار: مدير النظام (كل شيء) · مسؤول الرفع (رفع + إدخال يدوي + تصدير) · متابع (عرض + تصدير) · مستخدم البيانات الشخصية (عرض + كشف الحقول الحساسة + تصدير).
- الحقول الحساسة بلا تشفير (حسب قرارك): تُخفى بالصلاحيات، وكل «كشف كامل» يُسجَّل في `audit_logs`، والتصدير لا يتضمنها.
- ملف الإكسيل المرفوع يُحذف بعد المعالجة، وسجل الرفعة يبقى.
