@php $s = $batch->summary ?? []; @endphp

<div dir="rtl">
    <h2>مراجعة الرفعة: {{ $batch->file_name }} ({{ $batch->report_date->toDateString() }})</h2>

    @if(in_array($batch->status, ['queued', 'analyzing']))
        <p>جارٍ تحليل الملف... (تتحدث الصفحة تلقائياً)</p>
        <script>setTimeout(() => location.reload(), 3000);</script>

    @elseif($batch->status === 'failed')
        <div class="alert alert-danger">
            <p>{{ $batch->error }}</p>
            @if(!empty($s['errors']))
                <ul>@foreach($s['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
            @endif
        </div>
        <a href="{{ route('imports.index') }}">رجوع</a>

    @elseif($batch->status === 'review')
        <table>
            <tr><td>عدد الطلبات في الملف</td><td><b>{{ $batch->rows_total }}</b></td></tr>
            <tr><td>جديدة ستُضاف</td><td><b>{{ $batch->rows_inserted }}</b></td></tr>
            <tr><td>متغيّرة ستُحدَّث</td><td><b>{{ $batch->rows_updated }}</b></td></tr>
            <tr><td>منها تغيّر موقفها</td><td><b>{{ $batch->rows_status_changed }}</b></td></tr>
            <tr><td>محذوفة سابقاً وستعود</td><td><b>{{ $s['restored'] ?? 0 }}</b></td></tr>
            <tr><td style="color:#c00">غائبة عن الملف (ستُحذف حذفاً ناعماً)</td>
                <td><b style="color:#c00">{{ $batch->rows_missing }}</b></td></tr>
        </table>

        @if($batch->rows_total > 0 && $batch->rows_missing / $batch->rows_total > 0.1)
            <p style="color:#c00">⚠ عدد الطلبات الغائبة كبير، تأكد أنك رفعت الملف الصحيح.</p>
        @endif

        @foreach($s['warnings'] ?? [] as $w)
            <p>⚠ {{ $w }}</p>
        @endforeach

        <form method="POST" action="{{ route('imports.confirm', $batch) }}" style="display:inline">
            @csrf
            <button type="submit">تأكيد التنفيذ</button>
        </form>
        <form method="POST" action="{{ route('imports.cancel', $batch) }}" style="display:inline"
              onsubmit="return confirm('إلغاء الرفعة؟')">
            @csrf
            <button type="submit">إلغاء</button>
        </form>

    @else
        <p>حالة الرفعة: {{ $batch->status }}</p>
        <a href="{{ route('imports.index') }}">رجوع</a>
    @endif
</div>