<?php

use App\Exports\CompletionExport;
use App\Exports\RequestsExport;
use App\Exports\StatsExport;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PaymentImportController;
use App\Livewire\Admin\Users;
use App\Livewire\Completion\Index as CompletionIndex;
use App\Livewire\Dashboard;
use App\Livewire\Imports\Index as ImportsIndex;
use App\Livewire\ManualEntries\Edit as ManualEntriesEdit;
use App\Livewire\Requests\Index as RequestsIndex;
use App\Livewire\Requests\Show as RequestShow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use App\Livewire\Payments\Index as PaymentsIndex;


Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', Dashboard::class)->name('dashboard');

    Route::get('/centers-progress', \App\Livewire\CentersProgress::class)
    ->name('centers.progress');

    Route::get('/completion', CompletionIndex::class)->name('completion.index');
    Route::get('/completion/export', function (Request $r) {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1 ? $v : null;

        return Excel::download(
            new CompletionExport($date($r->query('from')), $date($r->query('to'))),
            'completion-'.now()->format('Y-m-d').'.xlsx'
        );
    })->middleware('can:export')->name('completion.export');

    Route::get('/requests', RequestsIndex::class)->name('requests.index');
    Route::get('/requests/export', function (Request $r) {
    $keys = ['search', 'center_id', 'stage_id', 'status_id', 'compliance', 'activity'];

    foreach (array_keys(\App\Models\TaqninRequest::DATE_FILTERS) as $date) {
        array_push($keys, "{$date}_from", "{$date}_to");
    }

    return Excel::download(
        new RequestsExport($r->only($keys)),
        'requests-'.now()->format('Y-m-d').'.xlsx'
    );
})->middleware('can:export')->name('requests.export');

    Route::get('/requests/{taqninRequest}', RequestShow::class)->name('requests.show');

    Route::get('/export/stats', fn () => Excel::download(new StatsExport, 'stats-168-'.now()->format('Y-m-d').'.xlsx'))
        ->middleware('can:export')->name('stats.export');

    Route::get('/imports', ImportsIndex::class)->middleware('can:upload')->name('imports.index');
    Route::post('/imports', [ImportController::class, 'store'])->middleware('can:upload')->name('imports.store');
    Route::get('/manual-entries', ManualEntriesEdit::class)->middleware('can:manual_entry')->name('manual.edit');
    Route::get('/users', Users::class)->middleware('can:manage_users')->name('users.index');

    Route::get('imports/{batch}/review', [ImportController::class, 'review'])->name('imports.review');
Route::post('imports/{batch}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
Route::post('imports/{batch}/cancel', [ImportController::class, 'cancel'])->name('imports.cancel');
});
Route::get('/inspection', \App\Livewire\Inspection\Index::class)
    ->middleware('auth')->name('inspection.index');
    Route::get('/decision', \App\Livewire\Decision\Index::class)
    ->middleware('auth')->name('decision.index');
Route::get('/contracting', \App\Livewire\Contracting\Index::class)
    ->middleware('auth')->name('contracting.index');
    Route::get('/recovery', \App\Livewire\Recovery\Index::class)
    ->middleware('auth')->name('recovery.index');

    Route::get('/payments', PaymentsIndex::class)->middleware('can:upload')->name('payments.index');
Route::post('/payments', [PaymentImportController::class, 'store'])->middleware('can:upload')->name('payments.store');
