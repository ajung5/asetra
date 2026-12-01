<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDisposalEvidence;
use App\Models\Bast;
use App\Services\AssetLifecycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AssetLifecycleController extends Controller {
    public function show(Request $r, Asset $asset) {
        abort_unless(AssetLifecycle::canRead($r->user(), $asset), 403);
        $proposal = AssetLifecycle::current($asset);
        $blocked =
            $asset->holder_id !== null || Bast::where('asset_id', $asset->id)->where('status', 'pending')->exists();
        $actions = array_filter(
            AssetLifecycle::ACTIONS,
            fn($label, $action) => AssetLifecycle::eligible($r->user(), $asset, $action, $proposal) &&
                (!$blocked || $action === 'activate'),
            ARRAY_FILTER_USE_BOTH
        );
        $disposals = $asset
            ->disposals()
            ->with(['evidence:id,asset_disposal_id,kind,size,sha256'])
            ->latest('id')
            ->paginate(10);
        return response()
            ->view('assets.lifecycle', compact('asset', 'proposal', 'actions', 'blocked', 'disposals'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function update(Request $r, Asset $asset, string $action, AssetLifecycle $service) {
        abort_unless(array_key_exists($action, AssetLifecycle::ACTIONS), 404);
        abort_unless(
            AssetLifecycle::canRead($r->user(), $asset) &&
                AssetLifecycle::eligible($r->user(), $asset, $action, AssetLifecycle::current($asset)),
            403
        );
        $rules = ['reason' => 'required|string|min:5|max:1000', 'revision' => 'required|integer|min:0'];
        if (in_array($action, ['verify', 'reject', 'finalize'], true)) {
            $rules['proposal_id'] = 'required|integer|min:1';
        }
        if ($action === 'purge') {
            $rules['confirmation'] = ['required', 'string', Rule::in(['HAPUS PERMANEN'])];
        }
        if ($action === 'propose') {
            $rules['kind'] = 'required|in:destruction,disposal';
        }
        if ($action === 'finalize') {
            $rules += [
                'approval_number' => 'required|string|max:150',
                'minutes_number' => 'required|string|max:150',
                'performed_at' => 'required|date_format:Y-m-d|before_or_equal:today',
                'method' => 'required|string|max:300',
                'operator' => 'required|string|max:300',
                'condition' => 'required|in:Baik,Rusak ringan,Rusak berat',
                'note' => 'nullable|string|max:1500',
                'document' => 'required|file|mimes:pdf|max:2048',
                'photo' => 'nullable|file|image|mimes:jpg,jpeg,png|max:2048',
                'confirmation' => ['required', 'string', Rule::in(['CATAT PELAKSANAAN'])]
            ];
        }
        $d = $r->validate($rules);
        $files = [];
        if ($action === 'finalize') {
            foreach (['document', 'photo'] as $key) {
                if ($r->hasFile($key)) {
                    $files[$key] = $r->file($key);
                }
            };
        }
        $service->execute($r->user(), $asset, $action, $d, $files);
        return redirect()
            ->route($action === 'purge' ? 'assets.index' : 'assets.lifecycle', $action === 'purge' ? [] : [$asset])
            ->with('success', 'Tindakan lifecycle berhasil dicatat.');
    }
    public function evidence(Request $r, Asset $asset, int $evidence) {
        abort_unless(AssetLifecycle::canRead($r->user(), $asset), 403);
        $record = AssetDisposalEvidence::whereKey($evidence)
            ->whereHas('disposal', fn($q) => $q->where('asset_id', $asset->id))
            ->firstOrFail();
        $bytes = base64_decode($record->content, true);
        abort_unless(
            $bytes !== false &&
                strlen($bytes) === (int) $record->size &&
                hash_equals($record->sha256, hash('sha256', $bytes)),
            500,
            'Integritas dokumen bukti gagal.'
        );
        $ext = match ($record->mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'bin'
        };
        return response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="bukti-' . $record->id . '.' . $ext . '"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff'
        ]);
    }
}
