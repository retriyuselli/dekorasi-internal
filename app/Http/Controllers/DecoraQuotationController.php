<?php

namespace App\Http\Controllers;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Support\ShieldPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DecoraQuotationController extends Controller
{
    /**
     * Perubahan status yang boleh dilakukan dari halaman ini: draf → dikirim → disetujui/ditolak.
     * Membuat proyek dari penawaran yang disetujui tetap di panel Filament.
     */
    private const TRANSITIONS = [
        'dikirim' => [QuotationStatus::Draft],
        'disetujui' => [QuotationStatus::Sent],
        'ditolak' => [QuotationStatus::Sent],
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Quotation')), 403);

        $status = $request->query('status');
        $q = trim((string) $request->string('q'));

        $quotations = Quotation::query()
            ->with('prospect')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', '%'.$q.'%')
                ->orWhereHas('prospect', fn ($p) => $p->where('name', 'like', '%'.$q.'%'))))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('issue_date')
            ->paginate(20)
            ->withQueryString();

        return view('decora.penawaran.index', [
            'quotations' => $quotations,
            'statuses' => QuotationStatus::cases(),
            'status' => $status,
            'q' => $q,
            'canUpdate' => $request->user()->can(ShieldPermission::make('update', 'Quotation')),
            'viewMode' => $request->query('view') === 'grid' ? 'grid' : 'tabel',
        ]);
    }

    public function show(Request $request, Quotation $quotation): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Quotation')), 403);

        return view('decora.penawaran.show', [
            'quotation' => $quotation->load(['prospect', 'project', 'items']),
            'canUpdate' => $request->user()->can(ShieldPermission::make('update', 'Quotation')),
        ]);
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()->can(ShieldPermission::make('update', 'Quotation')), 403);

        $data = $request->validate([
            'status' => ['required', 'in:dikirim,disetujui,ditolak'],
        ]);

        $target = QuotationStatus::from($data['status']);

        if (! in_array($quotation->status, self::TRANSITIONS[$data['status']], true)) {
            return back()->with('error', 'Status penawaran tidak bisa diubah dari '.$quotation->status->label().' ke '.$target->label().'.');
        }

        $quotation->update(['status' => $target]);

        return back()->with('status', 'Status penawaran diperbarui menjadi '.$quotation->status->label().'.');
    }
}
