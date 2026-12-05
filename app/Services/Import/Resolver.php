<?php

namespace App\Services\Import;

use App\Models\CenterAlias;
use App\Models\ComplianceStatus;
use App\Models\Stage;
use App\Models\Status;

/** يحوّل النصوص (مركز/شياخة، موقف، استيفاء) إلى معرّفات من الجداول المرجعية. */
class Resolver
{
    private array $aliases = [];
    private array $statuses = [];
    private array $compliance = [];
    private ?int $unclassifiedStageId = null;

    public array $newStatuses = [];
    public array $newCompliance = [];

    public function __construct()
    {
        foreach (CenterAlias::all() as $a) {
            $this->aliases[$a->raw_center.'|'.($a->raw_shiakha ?? '')] = $a->center_id;
        }
        $this->statuses = Status::pluck('id', 'name')->all();
        $this->compliance = ComplianceStatus::pluck('id', 'name')->all();
    }

    /** الشياخة المحددة لها أولوية على «أي شياخة». */
    public function center(string $raw, ?string $shiakha): ?int
    {
        return $this->aliases[$raw.'|'.($shiakha ?? '')] ?? $this->aliases[$raw.'|'] ?? null;
    }

    /** موقف جديد غير معروف → يُنشأ تحت مرحلة «غير مصنف» ويُرصد كتحذير. */
    public function status(string $name): int
    {
        if (isset($this->statuses[$name])) {
            return $this->statuses[$name];
        }

        $this->unclassifiedStageId ??= Stage::where('code', 'unclassified')->value('id');
        $status = Status::create([
            'code' => 'new_'.substr(md5($name), 0, 12),
            'name' => $name,
            'stage_id' => $this->unclassifiedStageId,
            'is_final' => false,
            'sort_order' => 900,
        ]);
        $this->newStatuses[] = $name;

        return $this->statuses[$name] = $status->id;
    }

    public function compliance(?string $name): ?int
    {
        if ($name === null) {
            return null;
        }
        if (! isset($this->compliance[$name])) {
            $this->compliance[$name] = ComplianceStatus::create(['name' => $name])->id;
            $this->newCompliance[] = $name;
        }

        return $this->compliance[$name];
    }
}
