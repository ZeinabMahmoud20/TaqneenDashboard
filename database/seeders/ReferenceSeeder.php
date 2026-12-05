<?php

namespace Database\Seeders;

use App\Models\{Center, CenterAlias, ComplianceStatus, Stage, Status};
use Illuminate\Database\Seeder;

/** يُولَّد من taqnin_168.sql - آمن لإعادة التشغيل (idempotent). */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['كفر الشيخ', 1],
            ['بيلا', 2],
            ['برج البرلس', 3],
            ['دسوق', 4],
            ['سيدي سالم', 5],
            ['قلين', 6],
            ['الحامول', 7],
            ['مطوبس', 8],
            ['الرياض', 9],
            ['بلطيم', 10],
            ['فوه', 11],
            ['سيدي غازي', 12],
            ['مسير', 13],
            ['المصيف', 14],
        ] as [$name, $order]) {
            Center::updateOrCreate(['name' => $name], ['sort_order' => $order]);
        }

        foreach ([
            ['م.كفر الشيخ', null, 'كفر الشيخ'],
            ['م.كفر الشيخ', 'سيدى غازى', 'سيدي غازي'],
            ['ق.كفر الشيخ أول', null, 'كفر الشيخ'],
            ['م.بيلا', null, 'بيلا'],
            ['ق.بيلا', null, 'بيلا'],
            ['م.البرلس', null, 'بلطيم'],
            ['م.البرلس', 'برج البرلس', 'برج البرلس'],
            ['م.دسوق', null, 'دسوق'],
            ['ق.دسوق', null, 'دسوق'],
            ['م.سيدى سالم', null, 'سيدي سالم'],
            ['م.قلين', null, 'قلين'],
            ['م.الحامول', null, 'الحامول'],
            ['م.مطوبس', null, 'مطوبس'],
            ['م.الرياض', null, 'الرياض'],
            ['م.فوه', null, 'فوه'],
        ] as [$raw, $shiakha, $center]) {
            CenterAlias::updateOrCreate(
                ['raw_center' => $raw, 'raw_shiakha' => $shiakha],
                ['center_id' => Center::where('name', $center)->value('id')]
            );
        }

        foreach ([
            ['review', 'مراجعة الطلب', 1],
            ['fee', 'سداد رسوم المعاينة', 2],
            ['inspection', 'المعاينة', 3],
            ['audit', 'التدقيق والرفع المساحي', 4],
            ['military', 'المساحة العسكرية', 5],
            ['pricing', 'التسعير', 6],
            ['committee', 'لجنة البت', 7],
            ['post_decision', 'ما بعد البت', 8],
            ['finished', 'منتهي', 9],
            ['unclassified', 'غير مصنف', 99],
        ] as [$code, $name, $order]) {
            Stage::updateOrCreate(['code' => $code], ['name_ar' => $name, 'sort_order' => $order]);
        }

        foreach ([
            ['review_pending', 'منتظر مراجعة الطلب', 'review', 0, 1],
            ['fee_pending', 'منتظر سداد رسوم المعاينة', 'fee', 0, 2],
            ['inspection_permit', 'منتظر تسجيل اذن معاينة', 'inspection', 0, 3],
            ['inspection_appointment', 'منتظر تسجيل موعد المعاينة', 'inspection', 0, 4],
            ['inspection_opinion', 'منتظر تسجيل رأى لجنة المعاينة ورفع ملف الخريطة الرقمية', 'inspection', 0, 5],
            ['audit_pending', 'منتظر تدقيق ملف الخريطة الرقمية', 'audit', 0, 6],
            ['resend_after_audit', 'منتظر إرسال الطلب للمراجعة بعد التدقيق', 'audit', 0, 7],
            ['survey_attachments', 'منتظر رفع مرفقات الرفع المساحي بواسطة الهيئة المصرية العامة للمساحة', 'audit', 0, 8],
            ['send_to_military', 'منتظر إرسال الطلب للمساحة العسكرية', 'military', 0, 9],
            ['military_study', 'منتظر دراسة المساحة العسكرية', 'military', 0, 10],
            ['military_study_legalization', 'منتظر دراسة المساحة العسكرية - دراسة تقنين الطلب', 'military', 0, 11],
            ['pricing_opinion', 'منتظر تسجيل رأى لجنة التسعير', 'pricing', 0, 12],
            ['committee_pending', 'منتظر لجنة البت (الموافقة - الرفض)', 'committee', 0, 13],
            ['post_decision_pending', 'منتظر (التعاقد - الازالة / الإسترداد)', 'post_decision', 0, 14],
            ['finished_contract', 'طلب منتهى بالتعاقد', 'finished', 1, 15],
            ['finished_recovery', 'طلب منتهى بالإسترداد / الإزالة', 'finished', 1, 16],
            ['finished_benefit', 'طلب منتهى بما عاد عليه من نفع', 'finished', 1, 17],
            ['closed', 'طلب مغلق', 'finished', 1, 18],
        ] as [$code, $name, $stage, $final, $order]) {
            Status::updateOrCreate(['code' => $code], [
                'name' => $name,
                'stage_id' => Stage::where('code', $stage)->value('id'),
                'is_final' => (bool) $final,
                'sort_order' => $order,
            ]);
        }

        foreach ([
            'مستوفى للضوابط والشروط',
            'غير مستوفى للضوابط والشروط',
            'غير مدقق',
        ] as $name) {
            ComplianceStatus::firstOrCreate(['name' => $name]);
        }
    }
}
