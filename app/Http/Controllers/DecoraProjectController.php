<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Support\ShieldPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DecoraProjectController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Project')), 403);

        $filters = [
            'q' => trim((string) $request->string('q')),
            'status' => (string) $request->string('status'),
        ];

        $projects = Project::query()
            ->with(['prospect', 'projectManager'])
            ->when($filters['q'] !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.$filters['q'].'%')
                ->orWhere('code', 'like', '%'.$filters['q'].'%')))
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('event_date')
            ->paginate(15)
            ->withQueryString();

        return view('decora.proyek.index', [
            'projects' => $projects,
            'filters' => $filters,
            'viewMode' => $request->query('view') === 'grid' ? 'grid' : 'tabel',
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Project')), 403);

        $canSeeFinance = $request->user()->can(ShieldPermission::make('viewAny', 'Payment'));

        return view('decora.proyek.show', [
            'project' => $project->load(['prospect', 'projectManager', 'quotations']),
            'canSeeFinance' => $canSeeFinance,
            'finance' => $canSeeFinance ? $project->profitLoss() : null,
        ]);
    }
}
