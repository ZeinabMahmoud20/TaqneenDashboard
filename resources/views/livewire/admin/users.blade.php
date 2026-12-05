<div class="space-y-5">

    {{-- رأس الصفحة --}}
    <div class="fade-up flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-sage-600">
                <x-icon name="users" class="h-4 w-4"/>
                الصلاحيات
            </p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">المستخدمون</h2>
            <p class="mt-1.5 text-sm text-muted">أضف مستخدمين، وحدّد أدوارهم، وتحكّم في تفعيل الحسابات.</p>
        </div>
        <span class="chip self-start sm:self-auto">
            <x-icon name="shield" class="h-4 w-4 text-sage-600"/>
            <b class="font-semibold text-ink">{{ number_format($users->count()) }}</b> مستخدم
        </span>
    </div>

    {{-- إضافة مستخدم --}}
    <section class="fade-up card overflow-hidden" style="--i:1">
        <div class="card-head">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sage-100 text-sage-700">
                    <x-icon name="user" class="h-5 w-5"/>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-ink">إضافة مستخدم جديد</h3>
                    <p class="text-[11px] text-muted">سيتمكن من الدخول فورًا بعد الإنشاء.</p>
                </div>
            </div>
        </div>

        <form wire:submit="create" class="grid gap-4 p-5 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <span class="label">الاسم</span>
                <input wire:model="name" placeholder="اسم المستخدم" class="input">
                @error('name')<span class="mt-1 block text-xs text-clay-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <span class="label">البريد الإلكتروني</span>
                <input wire:model="email" type="email" dir="ltr" placeholder="name@example.com" class="input text-left">
                @error('email')<span class="mt-1 block text-xs text-clay-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <span class="label">كلمة المرور</span>
                <input wire:model="password" type="password" dir="ltr" placeholder="••••••••" class="input text-left">
                @error('password')<span class="mt-1 block text-xs text-clay-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <span class="label">الدور</span>
                <select wire:model="role" class="input">
                    @foreach($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button class="btn btn-primary w-full">
                    <x-icon name="sparkles" class="h-4 w-4"/>
                    إضافة
                </button>
            </div>
        </form>
    </section>

    {{-- الجدول --}}
    <section class="fade-up card overflow-hidden" style="--i:2">
        <div class="overflow-x-auto">
            <table class="table-pro min-w-full">
                <thead>
                <tr class="text-right">
                    <th>المستخدم</th>
                    <th>البريد</th>
                    <th>الدور</th>
                    <th>الحالة</th>
                </tr>
                </thead>
                <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-linear-to-br from-sage-200 to-sage-400 text-xs font-bold text-sage-950">
                                    {{ mb_substr($u->name, 0, 1) }}
                                </span>
                                <div>
                                    <p class="font-semibold text-ink">{{ $u->name }}</p>
                                    @if($u->id === auth()->id())
                                        <p class="text-[11px] text-muted">حسابك</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="tabular-nums text-muted" dir="ltr">{{ $u->email }}</td>
                        <td>
                            @if($u->id === auth()->id())
                                <span class="chip chip-sm bg-sage-100 text-sage-700">{{ $u->role->label() }}</span>
                            @else
                                <select wire:change="changeRole({{ $u->id }}, $event.target.value)" class="input w-auto! px-3! py-1.5! text-xs!">
                                    @foreach($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach
                                </select>
                            @endif
                        </td>
                        <td>
                            @if($u->id !== auth()->id())
                                <button wire:click="toggle({{ $u->id }})"
                                        class="pressable inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold transition {{ $u->is_active ? 'bg-sage-100 text-sage-700 hover:bg-sage-200' : 'bg-clay-100 text-clay-700 hover:bg-clay-200' }}">
                                    <span class="dot {{ $u->is_active ? 'bg-sage-500' : 'bg-clay-500' }}"></span>
                                    {{ $u->is_active ? 'مفعّل' : 'معطّل' }}
                                </button>
                            @else
                                <span class="chip chip-sm">حسابك</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
