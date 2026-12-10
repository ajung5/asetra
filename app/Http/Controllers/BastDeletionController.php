<?php

namespace App\Http\Controllers;

use App\Models\Bast;
use App\Services\BastDeletion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BastDeletionController extends Controller {
    private function verifyPassword(Request $request): void {
        $request->validate(['password' => 'required|string|max:1024']);
        $key = 'bast-sensitive:' . $request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            abort(429, 'Terlalu banyak percobaan password. Coba lagi dalam satu menit.');
        }
        RateLimiter::hit($key, 60);
        if (!Hash::check($request->input('password'), $request->user()->getAuthPassword())) {
            throw ValidationException::withMessages(['password' => 'Password Admin tidak sesuai.']);
        }
        RateLimiter::clear($key);
    }

    public function archives(Request $request) {
        abort_unless($request->user()->admin(), 403);
        $archives = DB::table('bast_deletion_archives')
            ->select('id', 'actor_id', 'reason', 'document_count', 'document_refs', 'created_at', 'restored_at', 'restored_by', 'actor_snapshot', 'restored_actor_snapshot')
            ->orderByDesc('id')->paginate(25);
        return view('basts.deletion-archives', compact('archives'));
    }

    public function restore(Request $request, int $archive, BastDeletion $service) {
        abort_unless($request->user()->admin(), 403);
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:PULIHKAN BAST'
        ]);
        $this->verifyPassword($request);
        $service->restore($request->user(), $archive, $data['reason']);
        return redirect()->route('basts.archives')->with('success', 'Arsip BAST/BAP berhasil dipulihkan.');
    }

    public function destroy(Request $request, Bast $bast, BastDeletion $service) {
        abort_unless($request->user()->admin(), 403);
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:HAPUS BAST',
            'list_type' => 'nullable|in:handover,return'
        ]);
        $this->verifyPassword($request);
        $service->delete($request->user(), [$bast->id], $data['reason']);

        return redirect()
            ->route(($data['list_type'] ?? '') === 'return' ? 'basts.returns' : 'basts.index')
            ->with('success', 'BAST berhasil diarsipkan.');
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
        $this->verifyPassword($request);
        $count = $service->delete($request->user(), $data['ids'], $data['reason']);

        return redirect()
            ->route(($data['list_type'] ?? '') === 'return' ? 'basts.returns' : 'basts.index')
            ->with('success', "$count BAST berhasil diarsipkan.");
    }

    public function reset(Request $request, BastDeletion $service) {
        abort_unless($request->user()->admin() && BastDeletion::resetAllowed(), 403);
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:RESET SEMUA BAST'
        ]);
        $this->verifyPassword($request);
        $result = $service->reset($request->user(), $data['reason']);

        return redirect()
            ->route('basts.index')
            ->with('success', 'Reset ' . $result['count'] . ' BAST selesai. Backup privat: ' . $result['backup']);
    }
}
