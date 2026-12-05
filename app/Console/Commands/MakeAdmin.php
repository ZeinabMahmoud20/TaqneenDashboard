<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'taqnin:make-admin {email} {--name=مدير النظام}';
    protected $description = 'إنشاء (أو تحديث) مستخدم بدور مدير النظام';

    public function handle(): int
    {
        $password = $this->secret('كلمة المرور (8 أحرف على الأقل)');
        if (strlen((string) $password) < 8) {
            $this->error('كلمة المرور قصيرة.');
            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => $password, 'role' => Role::Admin, 'is_active' => true]
        );

        $this->info('تم.');
        return self::SUCCESS;
    }
}
