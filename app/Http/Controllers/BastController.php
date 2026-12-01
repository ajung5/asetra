<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\Access;
use App\Services\BastWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BastController extends Controller {
    public function index(Request $r) {
        $u = $r->user();
        $q = Bast::query();
        if (!$u->admin()) {
            $q->where(
                fn($q) => $q->where('manager_id', $u->id)->orWhere('user_id', $u->id)->orWhere('responsible_id', $u->id)
            );
        }

        $perPage = in_array($r->integer('per_page'), [10, 25, 50, 100], true) ? $r->integer('per_page') : 10;
        return view('basts.index', ['basts' => $q->orderByDesc('id')->paginate($perPage)->withQueryString()]);
    }

    public function create(Request $r, Asset $asset) {
        Access::prepareBast($r->user(), $asset);

        $ownerPeople = User::assignedTo((int) $asset->opd_id)->where('active', true)->orderBy('name')->get();
        $opds = Opd::orderBy('name')->get()->keyBy('id');
        $recipients = [];
        $users = User::where('active', true)->with('additionalAssignments')->orderBy('name')->get();
        $currentOpdId = $asset->holderOpdId();
        foreach ($users as $person) {
            if ($asset->holder_id && $person->id !== $asset->holder_id) {
                continue;
            }
            $assignments = $person->additionalAssignments
                ->map(fn($a) => ['opd_id' => $a->opd_id, 'position' => $a->position, 'functions' => $a->functions])
                ->all();
            $assignments[] = [
                'opd_id' => $person->opd_id,
                'position' => $person->position,
                'functions' => $person->functions
            ];
            foreach ($assignments as $assignment) {
                $id = (int) $assignment['opd_id'];
                if (
                    !isset($opds[$id]) ||
                    !in_array('holder', $assignment['functions'] ?? [], true) ||
                    !filled($assignment['position']) ||
                    ($currentOpdId && $id !== $currentOpdId)
                ) {
                    continue;
                }
                $recipients[$id][] = [
                    'id' => $person->id,
                    'name' => $person->name,
                    'position' => $assignment['position']
                ];
            }
        }

        return view('basts.form', [
            'asset' => $asset,
            'people' => $ownerPeople,
            'opds' => $opds,
            'recipients' => $recipients,
            'currentOpdId' => $currentOpdId,
            'dateBounds' => BastWorkflow::dateBounds($asset)
        ]);
    }

    public function store(Request $r, BastWorkflow $service) {
        $d = $r->validate([
            'number' => 'required|string|max:100|unique:basts',
            'type' => 'required|in:handover,return',
            'occurred_at' => 'required|date_format:Y-m-d|before_or_equal:today',
            'asset_id' => 'required|exists:assets,id',
            'user_id' => 'required|exists:users,id',
            'responsible_id' => 'required|exists:users,id',
            'holder_opd_id' => 'nullable|integer|exists:opds,id'
        ]);
        $b = $service->create($r->user(), $d);

        return redirect()->route('basts.show', $b);
    }

    public function show(Request $r, Bast $bast) {
        Access::bast($r->user(), $bast);

        return view('basts.show', compact('bast'));
    }

    public function approve(Request $r, Bast $bast, BastWorkflow $service) {
        $r->validate(['confirmation' => 'accepted']);
        $service->approve($r->user(), $bast);

        return back()->with('success', 'Persetujuan tercatat. Pengguna aset berubah setelah seluruh pihak yang diwajibkan menyetujui.');
    }

    public function cancel(Request $r, Bast $bast, BastWorkflow $service) {
        $d = $r->validate(['reason' => 'required|string|min:5|max:1000']);
        $service->cancel($r->user(), $bast, $d['reason']);

        return back();
    }

    public function preview(Request $r, Bast $bast) {
        Access::bast($r->user(), $bast);

        return response()->view('basts.preview', compact('bast'))->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $r, Bast $bast) {
        Access::bast($r->user(), $bast);

        $pdf = Pdf::loadView('basts.pdf', compact('bast'))->setPaper('a4');
        $options = $pdf->getDomPDF()->getOptions();
        foreach (array_unique([$options->getFontDir(), $options->getFontCache()]) as $directory) {
            if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
                throw new \RuntimeException('Direktori cache font PDF tidak dapat dibuat: '.$directory);
            }
            if (! is_writable($directory)) {
                throw new \RuntimeException('Direktori cache font PDF tidak dapat ditulis: '.$directory);
            }
        }
        $filename = 'BAST-' . $bast->id . '.pdf';
        $response = $r->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }
}
