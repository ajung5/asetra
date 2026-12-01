<?php

namespace App\Http\Controllers;

use App\Models\Bast;
use App\Services\BastDeletion;
use Illuminate\Http\Request;

class BastDeletionController extends Controller {
    public function destroy(Request $request, Bast $bast, BastDeletion $service) {
        abort_unless($request->user()->admin(), 403);
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:HAPUS BAST',
            'list_type' => 'nullable|in:handover,return'
        ]);
        $service->delete($request->user(), [$bast->id], $data['reason']);

        return redirect()
            ->route(($data['list_type'] ?? '') === 'return' ? 'basts.returns' : 'basts.index')
            ->with('success', 'BAST berhasil dihapus.');
    }

    public function bulk(Request $request, BastDeletion $service) {
        abort_unless($request->user()->admin(), 403);
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer|distinct|exists:basts,id',
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:HAPUS BAST',
            'list_type' => 'nullable|in:handover,return'
        ]);
        $count = $service->delete($request->user(), $data['ids'], $data['reason']);

        return redirect()
            ->route(($data['list_type'] ?? '') === 'return' ? 'basts.returns' : 'basts.index')
            ->with('success', "$count BAST berhasil dihapus.");
    }

    public function reset(Request $request, BastDeletion $service) {
        abort_unless($request->user()->admin() && BastDeletion::resetAllowed(), 403);
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:RESET SEMUA BAST'
        ]);
        $result = $service->reset($request->user(), $data['reason']);

        return redirect()
            ->route('basts.index')
            ->with('success', 'Reset ' . $result['count'] . ' BAST selesai. Backup privat: ' . $result['backup']);
    }
}
