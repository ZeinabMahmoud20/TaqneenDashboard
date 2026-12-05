<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Uploader = 'uploader';
    case Viewer = 'viewer';
    case Sensitive = 'sensitive';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير النظام',
            self::Uploader => 'مسؤول الرفع',
            self::Viewer => 'متابع (عرض فقط)',
            self::Sensitive => 'مستخدم البيانات الشخصية',
        };
    }

    /** مصفوفة الصلاحيات (عرض اللوحة والطلبات متاح لأي مستخدم مفعّل). */
    public function abilities(): array
    {
        return match ($this) {
            self::Admin => ['upload', 'manual_entry', 'view_sensitive', 'manage_users', 'export'],
            self::Uploader => ['upload', 'manual_entry', 'export'],
            self::Viewer => ['export'],
            self::Sensitive => ['view_sensitive', 'export'],
        };
    }
}
