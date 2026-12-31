<?php

namespace Tests\Feature;

use App\Livewire\Completion\Index;
use App\Models\Center;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CompletionPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function request(int $centerId, string $statusCode, string $receivedAt, int $n): void
    {
        DB::table('requests')->insert([
            'request_number' => 'REQ-'.$n,
            'center_raw' => 'raw',
            'center_id' => $centerId,
            'status_id' => Status::where('code', $statusCode)->value('id'),
            'received_at' => $receivedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_page_shows_completion_per_center_sorted_desc_with_total(): void
    {
        $first = Center::orderBy('sort_order')->first();
        $second = Center::orderBy('sort_order')->skip(1)->first();

        $this->request($first->id, 'finished_contract', '2026-05-10 10:00:00', 1);
        $this->request($first->id, 'closed', '2026-06-10 10:00:00', 2);
        $this->request($first->id, 'fee_pending', '2026-06-11 10:00:00', 3);
        $this->request($second->id, 'finished_contract', '2026-05-10 10:00:00', 4);
        $this->request($second->id, 'fee_pending', '2026-05-12 10:00:00', 5);
        $this->request($second->id, 'fee_pending', '2026-05-13 10:00:00', 6);
        $this->request($second->id, 'fee_pending', '2026-05-14 10:00:00', 7);

        $this->actingAs($this->admin());

        $this->get(route('completion.index'))
            ->assertOk()
            ->assertSee('نسبة الإنجاز لكل مركز')
            ->assertSee($first->name)
            ->assertSee($second->name)
            ->assertSee('66.7%')
            ->assertSee('25.0%')
            ->assertSee('الإجمالي');

        // الفلتر على تاريخ الاستلام: طلبات شهر مايو فقط -> المركز الأول 1/1 = 100%
        Livewire::test(Index::class)
            ->set('dateFrom', '2026-05-01')
            ->set('dateTo', '2026-05-31')
            ->assertSee('100.0%')
            ->assertSee('25.0%')
            ->assertDontSee('66.7%');
    }

    public function test_export_returns_excel_download(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('completion.export', ['from' => '2026-05-01', 'to' => '2026-05-31']));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('content-type'));
    }
}
