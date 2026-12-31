<?php

namespace App\Livewire\Payments;

use App\Models\PaymentBatch;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'رفع الرسوم'])]
class Index extends Component
{
    public function render()
    {
        $batches = PaymentBatch::with('uploader')->orderByDesc('id')->limit(30)->get();

        return view('livewire.payments.index', [
            'batches' => $batches,
            'running' => $batches->contains(fn ($b) => $b->isRunning()),
        ]);
    }
}
