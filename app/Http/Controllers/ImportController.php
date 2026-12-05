<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessImport;
use App\Models\ImportBatch;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    /** رفع عادي (multipart) بدون Livewire. الصلاحية can:upload على الـ route. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => 'required|file|extensions:xlsx,xlsm|max:51200',
            'report_date' => 'required|date',
        ], [
            'file.required' => 'اختر ملف الإكسيل.',
            'file.extensions' => 'الملف يجب أن يكون xlsx.',
            'file.max' => 'حجم الملف أكبر من 50 ميجا.',
            'report_date.required' => 'أدخل تاريخ التقرير.',
        ]);

        // ملف أقدم من آخر رفعة ناجحة → تحذير وتأكيد صريح (قد يُرجع المواقف للخلف)
        $latest = ImportBatch::where('status', 'done')->max('report_date');
        if ($latest && $data['report_date'] < substr($latest, 0, 10) && ! $request->boolean('confirm_older')) {
            return back()->withInput($request->except('file'))->with(
                'older_warning',
                "تاريخ التقرير أقدم من آخر رفعة ({$latest}). رفعه قد يُرجع مواقف الطلبات للخلف. أكّد للمتابعة واختر الملف مرة أخرى."
            );
        }

        $file = $request->file('file');
        $batch = ImportBatch::create([
            'file_name' => $file->getClientOriginalName(),
            'report_date' => $data['report_date'],
            'status' => 'queued',
            'stored_path' => $file->store('imports'),
            'uploaded_by' => $request->user()->id,
        ]);

        ProcessImport::dispatch($batch->id);

        return redirect()->route('imports.index')->with('ok', 'تم رفع الملف وبدأت المعالجة.');
    }
}
