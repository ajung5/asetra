<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\User;
use App\Services\Access;
use App\Services\BastWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BastController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $q = Bast::query();
        if (! $u->admin()) {
            $q->where(fn ($q) => $q->where('manager_id', $u->id)->orWhere('user_id', $u->id)->orWhere('responsible_id', $u->id));
        }

        return view('basts.index', ['basts' => $q->latest()->paginate(10)]);
    }

    public function create(Request $r, Asset $asset)
    {
        Access::manage($r->user(), $asset);

        return view('basts.form', ['asset' => $asset, 'people' => User::assignedTo((int) $asset->opd_id)->where('active', true)->get()]);
    }

    public function store(Request $r, BastWorkflow $service)
    {
        $d = $r->validate(['number' => 'required|string|max:100|unique:basts', 'type' => 'required|in:handover,return', 'occurred_at' => 'required|date|before_or_equal:today', 'asset_id' => 'required|exists:assets,id', 'manager_id' => 'required|exists:users,id', 'user_id' => 'required|exists:users,id', 'responsible_id' => 'required|exists:users,id']);
        $b = $service->create($r->user(), $d);

        return redirect()->route('basts.show', $b);
    }

    public function show(Request $r, Bast $bast)
    {
        Access::bast($r->user(), $bast);

        return view('basts.show', compact('bast'));
    }

    public function approve(Request $r, Bast $bast, BastWorkflow $service)
    {
        $r->validate(['confirmation' => 'accepted']);
        $service->approve($r->user(), $bast);

        return back()->with('success', 'Persetujuan tercatat. Pengguna aset berubah setelah ketiga pihak menyetujui.');
    }

    public function cancel(Request $r, Bast $bast, BastWorkflow $service)
    {
        $d = $r->validate(['reason' => 'required|string|min:5|max:1000']);
        $service->cancel($r->user(), $bast, $d['reason']);

        return back();
    }

    public function preview(Request $r, Bast $bast)
    {
        Access::bast($r->user(), $bast);

        return response()->view('basts.preview', compact('bast'))->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $r, Bast $bast)
    {
        Access::bast($r->user(), $bast);

        $pdf = Pdf::loadView('basts.pdf', compact('bast'))->setPaper('a4');
        $filename = 'BAST-'.$bast->id.'.pdf';
        $response = $r->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }
}
