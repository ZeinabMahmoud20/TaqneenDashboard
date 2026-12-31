<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPaymentImport;
use App\Models\PaymentBatch;
use Illuminate\Http\Request;

class PaymentImportController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,xlsm|max:51200',
        ], [
            'file.required' => 'اختر ملف الإكسيل.',
            'file.extensions' => 'الملف يجب أن يكون xlsx.',
            'file.max' => 'حجم الملف أكبر من 50 ميجا.',
        ]);

        $file = $request->file('file');
        $batch = PaymentBatch::create([
            'file_name' => $file->getClientOriginalName(),
            'status' => 'queued',
            'stored_path' => $file->store('imports'),
            'uploaded_by' => $request->user()->id,
        ]);

        ProcessPaymentImport::dispatch($batch->id);

        return redirect()->route('payments.index')->with('ok', 'تم رفع الملف وبدأت المعالجة.');
    }
}
