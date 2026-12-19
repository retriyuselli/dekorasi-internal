<?php

namespace App\Modules\Sales\Actions;

use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateProjectFromQuotation
{
    /**
     * @param  array{name: string, event_type: string, event_date: string, venue?: ?string}  $data
     */
    public function execute(Quotation $quotation, array $data): Project
    {
        return DB::transaction(function () use ($quotation, $data): Project {
            $locked = Quotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== QuotationStatus::Approved) {
                throw ValidationException::withMessages([
                    'status' => 'Proyek hanya bisa dibuat dari penawaran yang sudah disetujui.',
                ]);
            }

            if ($locked->project_id !== null) {
                throw ValidationException::withMessages([
                    'project_id' => 'Penawaran ini sudah punya proyek.',
                ]);
            }

            $project = Project::query()->create([
                'company_id' => $locked->company_id,
                'prospect_id' => $locked->prospect_id,
                'name' => $data['name'],
                'event_type' => $data['event_type'],
                'event_date' => $data['event_date'],
                'venue' => $data['venue'] ?? null,
                'status' => ProjectStatus::Pending,
            ]);

            $locked->forceFill(['project_id' => $project->id])->save();

            return $project;
        });
    }
}
