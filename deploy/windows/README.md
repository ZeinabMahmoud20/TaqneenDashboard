# تشغيل عامل الطابور تلقائيًا على Windows Server + IIS

الرفع في `/imports` بيسجّل المهمة في جدول `jobs` (لأن `QUEUE_CONNECTION=database`).
المعالجة الفعلية بتحصل في عملية منفصلة: `php artisan queue:work`.
لو العملية دي مش شغالة، الرفعة تفضل **«في الانتظار»** للأبد. لذلك لازم تشتغل كخدمة Windows
تبدأ مع السيرفر وترجع تقوم لوحدها لو وقعت.

---

## 1) قبل التثبيت: إعدادات ضرورية

### PHP CLI (نفس النسخة اللي IIS شغّال عليها)
- اعرف مسار `php.ini` الخاص بالـ CLI: `"C:\Program Files\PHP\php.exe" --ini`
- `memory_limit = 2048M` — الافتراضي 128M/256M لا يكفي لقراءة ملفات الإكسيل.
- الإضافات مفعّلة: `zip`, `gd`, `mbstring`, `intl`, `xml`, `fileinfo`.
- `max_execution_time = 0` (الـ CLI بيتجاهلها غالبًا، لكن اتركها 0).

### PHP الخاص بالموقع (FastCGI / IIS)
- `upload_max_filesize = 64M`
- `post_max_size = 68M`
- `max_execution_time = 300`

### IIS نفسه (حد الطلب الافتراضي ~28.6MB)
في `web.config` جذر الموقع:

```xml
<system.webServer>
  <security>
    <requestFiltering>
      <requestLimits maxAllowedContentLength="67108864" />
    </requestFiltering>
  </security>
</system.webServer>
```

### صلاحيات المجلدات
الهوية اللي بيشتغل بيها الموقع (`IIS AppPool\<AppPoolName>`) والخدمة لازم يكون عندها
تعديل (Modify) على:

```
storage\
bootstrap\cache\
```

مثال (PowerShell كمسؤول):

```powershell
icacls "D:\inetpub\TaqneenDashboard\storage" /grant "IIS AppPool\Taqneen:(OI)(CI)M" /T
icacls "D:\inetpub\TaqneenDashboard\bootstrap\cache" /grant "IIS AppPool\Taqneen:(OI)(CI)M" /T
```

### `.env` على السيرفر

```
APP_ENV=production
APP_DEBUG=false
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=960
```

> `DB_QUEUE_RETRY_AFTER` لازم يكون أكبر من مهلة المهمة (`ProcessImport::$timeout = 900`)،
> وإلا ممكن المهمة تتنفذ مرتين في نفس الوقت.

---

## 2) تثبيت الخدمة (الطريقة الموصى بها: NSSM)

من PowerShell **كمسؤول**:

```powershell
cd D:\inetpub\TaqneenDashboard

powershell -ExecutionPolicy Bypass -File .\deploy\windows\install-queue-service.ps1 `
    -AppPath "D:\inetpub\TaqneenDashboard" `
    -PhpExe  "C:\Program Files\PHP\php.exe"
```

السكربت:

- يتحقق من وجود `artisan` و`php.exe` و`memory_limit`.
- يثبّت NSSM تلقائيًا (Chocolatey أو تنزيل مباشر).
- يسجّل خدمة اسمها `TaqneenQueue` بـ:
  `php artisan queue:work --memory=1024 --timeout=900 --tries=1 --sleep=3`
- يضبط البدء التلقائي `SERVICE_AUTO_START` وإعادة التشغيل عند الوقوع.
- يكتب مخرجات العامل في `storage\logs\queue.log` مع تدوير كل 10MB.
- يشغّل الخدمة ويطبع حالتها وآخر السجل.

للتشغيل تحت حساب مخصص (أفضل من `LocalSystem`):

```powershell
powershell -ExecutionPolicy Bypass -File .\deploy\windows\install-queue-service.ps1 `
    -AppPath "D:\inetpub\TaqneenDashboard" `
    -PhpExe  "C:\Program Files\PHP\php.exe" `
    -RunAsUser ".\svc_taqneen" -RunAsPassword "كلمة-المرور"
```

أوامر اليومية:

```powershell
Get-Service TaqneenQueue
Restart-Service TaqneenQueue
Get-Content "D:\inetpub\TaqneenDashboard\storage\logs\queue.log" -Tail 50
```

---

## 3) البديل: ملف `.bat` + Task Scheduler

ده نفس أسلوب `schedule-run.bat` اللي في المشروع التاني، لكن فيه فرق مهم:

| | `schedule:run` | `queue:work` |
|---|---|---|
| طبيعته | يشتغل وينتهي فورًا | عملية مستمرة (daemon) |
| التكرار | مهمة **كل دقيقة** | مهمة **عند بدء التشغيل** فقط |
| حد زمني | لا يهم | لازم بدون حد (Unlimited) |

> ⚠️ **متحاولش** تشغّل `queue:work` كل دقيقة وتقتله بعدها؛ ولا تشغّل NSSM **و** Task Scheduler مع بعض
> (عاملين على نفس الطابور = احتمال معالجة مضاعفة).

الملف الجاهز: `deploy\windows\queue-run.bat` — بيلفّ في حلقة:
يشغّل `queue:work`، ولو خرج لأي سبب (restart / ذاكرة / crash) يستنى 5 ثواني ويشغّله تاني،
ويكتب في `storage\logs\queue.log` مع تدوير عند 10MB. بيحدد جذر المشروع تلقائيًا من مكان الملف،
وبيستخدم `C:\xampp\php\php.exe` لو موجود وإلا `php` من الـ PATH.

```bat
@echo off
setlocal
cd /d "%~dp0..\.." || goto :error
if not exist "artisan" goto :error
if not exist "storage\logs" mkdir "storage\logs" >nul 2>&1

set "PHP_EXE=%~1"
if not defined PHP_EXE set "PHP_EXE=C:\xampp\php\php.exe"
if not exist "%PHP_EXE%" set "PHP_EXE=php"

:loop
"%PHP_EXE%" artisan queue:work --memory=1024 --timeout=900 --tries=1 --sleep=3 >> "storage\logs\queue.log" 2>&1
ping -n 6 127.0.0.1 >nul
goto :loop
```

تسجيل المهمة (PowerShell **كمسؤول**):

```powershell
$bat = "D:\inetpub\TaqneenDashboard\deploy\windows\queue-run.bat"

$action = New-ScheduledTaskAction -Execute "cmd.exe" `
    -Argument "/c `"$bat`"" `
    -WorkingDirectory (Split-Path $bat)

$trigger = New-ScheduledTaskTrigger -AtStartup

$settings = New-ScheduledTaskSettingsSet `
    -RestartCount 999 `
    -RestartInterval (New-TimeSpan -Minutes 1) `
    -ExecutionTimeLimit ([TimeSpan]::Zero) `
    -MultipleInstances IgnoreNew `
    -StartWhenAvailable

Register-ScheduledTask -TaskName "TaqneenQueue" `
    -Action $action -Trigger $trigger -Settings $settings `
    -User "SYSTEM" -RunLevel Highest
```

أو من واجهة **Task Scheduler**:
1. Create Task → **General**: «Run whether user is logged on or not» + «Run with highest privileges».
2. **Triggers**: At startup.
3. **Actions**: Start a program → `cmd.exe`، Arguments: `/c "D:\inetpub\TaqneenDashboard\deploy\windows\queue-run.bat"`، Start in: مجلد المشروع.
4. **Settings**: شيل علامة «Stop the task if it runs longer than…» وفعّل «If the task fails, restart every 1 minute».

أوامر التحكم:

```powershell
Get-ScheduledTask -TaskName TaqneenQueue | Get-ScheduledTaskInfo
Start-ScheduledTask  -TaskName TaqneenQueue
Stop-ScheduledTask   -TaskName TaqneenQueue
```

### ولو عايز `schedule-run.bat` كمان (للمهام المجدولة)

المشروع الحالي ليس فيه مهام مجدولة بعد، لكن لو أضفت لاحقًا (تنظيف سجلات، لقطات يومية…):

```bat
@echo off
cd /d "%~dp0..\.."
if not exist "storage\logs" mkdir "storage\logs" >nul 2>&1
C:\xampp\php\php.exe artisan schedule:run >> "storage\logs\schedule.log" 2>&1
```

وسجّلها كمهمة **كل دقيقة** (Repetition: every 1 minute, indefinitely)، مش عند بدء التشغيل.

> عيب طريقة الـ bat: مفيش تحكم في العملية زي NSSM ولا إعادة تشغيل على مستوى الخدمة،
> لكن الحلقة داخل الملف بتغطي أغلب الحالات، وهي مألوفة لك.

---

## 4) بعد كل نشر / تحديث للكود

العامل عملية طويلة العمر، فالكود القديم يفضل محمّل في الذاكرة حتى لو حدّثت الملفات:

```powershell
cd D:\inetpub\TaqneenDashboard

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# لو غيّرت ملفات الواجهة:
npm ci
npm run build

# الأهم: خلّي العامل يقرأ الكود الجديد
php artisan queue:restart

# بعد كده حسب طريقة التشغيل:
Restart-Service TaqneenQueue          # لو NSSM
# أو: Stop-ScheduledTask TaqneenQueue; Start-ScheduledTask TaqneenQueue   # لو .bat + Task Scheduler
```

ملاحظة: `public\build\manifest.json` لازم يكون موجود على السيرفر
(انقله من جهاز البناء أو شغّل `npm run build` على السيرفر)، وإلا الواجهة تطلع خطأ
`Vite manifest not found`.

---

## 5) المراقبة والتشخيص

| المشكلة | الفحص |
|---|---|
| رفعة واقفة «في الانتظار» | `Get-Service TaqneenQueue` — لو Stopped: `Restart-Service TaqneenQueue` |
| العامل بيقف بعد رفعة | راجع `storage\logs\queue.log` — غالبًا `Memory limit exceeded`، ارفع `memory_limit` |
| المهمة فشلت | جدول `import_batches` (عمود `error`) + `php artisan queue:failed` |
| مفيش أي سجل | تأكد من `AppDirectory` في الخدمة: `nssm dump TaqneenQueue` |

فحص سريع أن الطابور شغّال فعلًا:

```powershell
php artisan queue:monitor default --max=100
```

لو عدد الـ jobs بيزيد وما بينقصش، يبقى العامل مش شغال.

### نصيحة إضافية
جدولة إعادة تشغيل يومية للخدمة (مثلًا 3 صباحًا) بتحرر أي تسريب ذاكرة وتضمن بداية نظيفة:

```powershell
schtasks /Create /TN "TaqneenQueue Restart" /SC DAILY /ST 03:00 /TR "powershell -Command Restart-Service TaqneenQueue" /RU SYSTEM /F
```

---

## 6) ملاحظات مهمة

- **خدمة واحدة كافية** لبداية. لو بقى فيه رفع متزامن كثيف، تقدر تسجّل خدمة تانية بنفس الأمر
  (باسم مختلف) وتوزّع الحمل تلقائيًا.
- على Windows مفيش `pcntl`، فخيار `--timeout` بيبقى فعّاله جزئيًا. لو مهمة علّقت،
  `Restart-Service TaqneenQueue` بيحلها.
- `--memory=1024` معناها إن العامل يخرج بهدوء بعد المهمة الحالية لو تعدّى الحد،
  وNSSM بيرجّعه تلقائيًا — ده سلوك مقصود وليس خطأ.
- `CACHE_STORE=database` مطلوب شغّال لأن `queue:restart` بيعتمد عليه.
- متشغّلش `php artisan queue:listen` في الإنتاج؛ استخدم `queue:work`.
