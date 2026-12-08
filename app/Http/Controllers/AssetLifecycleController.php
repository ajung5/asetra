<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\Opd;
use App\Models\AssetDisposalEvidence;
use App\Models\Bast;
use App\Services\AssetLifecycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AssetLifecycleController extends Controller {
    public function index(Request $r) {
        $actor = $r->user();
        abort_unless(AssetLifecycle::canList($actor), 403);
        $opdIds = $actor->opdIdsForFunctions(['manager', 'responsible']);
        $opds = Opd::query()->when(!$actor->admin(), fn($q) => $q->whereIn('id', $opdIds))
            ->orderBy('name')->get(['id', 'name']);

        // Match lifecycle detail authorization, not the broader inventory/holder scope.
        $base = AssetDisposal::query()->whereHas('asset',
            fn($q) => $q->when(!$actor->admin(), fn($q) => $q->whereIn('opd_id', $opdIds)));
        $statuses = [
            'pending' => 'Menunggu verifikasi',
            'verified' => 'Terverifikasi',
            'finalized' => 'Pelaksanaan tercatat',
            'rejected' => 'Ditolak / dibatalkan',
        ];
        $kinds = ['destruction' => 'Pemusnahan fisik', 'disposal' => 'Penghapusan administratif'];
        $summary = array_fill_keys(array_keys($statuses), 0);
        $finalized = array_fill_keys(array_keys($kinds), 0);
        foreach ((clone $base)->selectRaw('status, kind, COUNT(*) as total')->groupBy('status', 'kind')->get() as $row) {
            if (isset($summary[$row->status])) {
                $summary[$row->status] += (int) $row->total;
            }
            if ($row->status === 'finalized' && isset($finalized[$row->kind])) {
                $finalized[$row->kind] += (int) $row->total;
            }
        }

        $q = $r->query('q', '');
        $q = is_string($q) ? mb_substr(trim($q), 0, 150) : '';
        $status = $r->query('status', '');
        $status = is_string($status) && isset($statuses[$status]) ? $status : '';
        $kind = $r->query('kind', '');
        $kind = is_string($kind) && isset($kinds[$kind]) ? $kind : '';
        $opdId = $r->integer('opd_id');
        $perPage = in_array($r->integer('per_page'), [10, 25, 50, 100], true) ? $r->integer('per_page') : 10;
        $query = (clone $base)->with(['asset.opd', 'proposer:id,name']);
        if ($q !== '') {
            $term = '%'.$q.'%';
            $query->whereHas('asset', fn($a) => $a->where(fn($b) => $b
                ->where('name', 'like', $term)
                ->orWhere('inventory_id', 'like', $term)
                ->orWhere('imei', 'like', $term)
                ->orWhere('category', 'like', $term)
                ->orWhereHas('opd', fn($o) => $o->where('name', 'like', $term))));
        }
        if ($status !== '') $query->where('status', $status);
        if ($kind !== '') $query->where('kind', $kind);
        if ($opdId > 0) $query->whereHas('asset', fn($a) => $a->where('opd_id', $opdId));
        $records = $query->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'verified' THEN 1 ELSE 2 END")
            ->latest('id')->paginate($perPage)->appends(compact('q', 'status', 'kind') + ['opd_id' => $opdId, 'per_page' => $perPage]);

        $pendingAssetIds = Bast::whereIn('asset_id', $records->getCollection()->pluck('asset_id'))
            ->where('status', 'pending')->pluck('asset_id')->all();
        $actions = [];
        foreach ($records as $record) {
            $asset = $record->asset;
            if ($asset->holder_id !== null || in_array($asset->id, $pendingAssetIds, true)) continue;
            foreach (['verify', 'finalize', 'reject'] as $action) {
                if (AssetLifecycle::eligible($actor, $asset, $action, $record)) {
                    $actions[$record->id] = $action;
                    break;
                }
            }
        }

        return response()->view('assets.disposals', compact(
            'records', 'summary', 'finalized', 'statuses', 'kinds', 'opds', 'q', 'status', 'kind', 'opdId', 'perPage', 'actions'
        ))->header('Cache-Control', 'private, no-store');
    }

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
        $history = $asset->disposals()->with(['evidence:id,asset_disposal_id,kind,size,sha256'])->latest('id');
        $selectedProposal = $r->integer('proposal');
        if ($selectedProposal > 0) {
            abort_unless((clone $history)->whereKey($selectedProposal)->exists(), 404);
            $history->whereKey($selectedProposal);
        }
        $disposals = $history->paginate(10)->withQueryString();
        return response()
            ->view('assets.lifecycle', compact('asset', 'proposal', 'actions', 'blocked', 'disposals', 'selectedProposal'))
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
