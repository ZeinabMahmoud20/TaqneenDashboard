<?php

namespace App\Livewire\Imports;

use App\Models\ImportBatch;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** سجل الرفعات فقط (الرفع نفسه عبر ImportController). */
#[Layout('layouts.app', ['title' => 'رفع الملف'])]
class Index extends Component
{
    public function render()
    {
        $batches = ImportBatch::with('uploader')->orderByDesc('id')->limit(30)->get();

        return view('livewire.imports.index', [
            'batches' => $batches,
            'running' => $batches->contains(fn ($b) => $b->isRunning()),
        ]);
    }
}
