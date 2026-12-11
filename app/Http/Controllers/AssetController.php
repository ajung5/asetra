<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\Access;
use App\Services\AssetCoordinates;
use App\Services\AssetLifecycle;
use App\Services\AssetPhotos;
use App\Services\AssetTracking;
use App\Services\InventoryDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssetController extends Controller {
    public const FIELDS = [
        'inventory_id',
        'code',
        'name',
        'category',
        'brand',
        'model',
        'serial',
        'imei',
        'acquired_at',
        'price',
        'source',
        'vendor',
        'document',
        'accessories',
        'condition',
        'location',
        'unit',
        'note',
        'opd_id',
        'holder_id',
        'archived',
        'lifecycle_state'
    ];

    public function query(Request $r) {
        $q = Access::assets($r->user())->with(['opd', 'holder']);
        $lifecycle = $r->input('lifecycle', 'all');
        if ($lifecycle === 'archived') {
            $q->where(
                fn($q) => $q
                    ->where('lifecycle_state', 'archived')
                    ->orWhere(fn($q) => $q->where('lifecycle_state', 'active')->where('archived', true))
            );
        } elseif ($lifecycle !== 'all') {
            if (
                is_string($lifecycle) &&
                $lifecycle !== 'active' &&
                array_key_exists($lifecycle, AssetLifecycle::STATES)
            ) {
                $q->where('lifecycle_state', $lifecycle);
            } else {
                $q->operational();
            }
        }
        if ($r->filled('q')) {
            $term = '%' . $r->string('q') . '%';
            $q->where(
                fn($b) => $b
                    ->where('name', 'like', $term)
                    ->orWhere('inventory_id', 'like', $term)
                    ->orWhere('serial', 'like', $term)
                    ->orWhere('imei', 'like', $term)
                    ->orWhere('category', 'like', $term)
                    ->orWhereHas('holder', fn($u) => $u->where('name', 'like', $term))
            );
        }
        $category = $r->input('category');
        if (is_string($category) && $category !== '') {
            $q->whereHas('assetCategory', fn($query) => $query->where('name_key', AssetCategory::key($category)));
        }
        if ($r->filled('condition')) {
            $q->where('condition', $r->input('condition'));
        }
        if ($r->filled('opd_id')) {
            $q->where('opd_id', $r->integer('opd_id'));
        }
        if ($r->input('status') === 'available') {
            $q->operational()->whereNull('holder_id');
        }
        if ($r->input('status') === 'used') {
            $q->operational()->whereNotNull('holder_id');
        }
        $sort = in_array($r->input('sort'), self::FIELDS, true) ? $r->input('sort') : 'id';
        $dir = $r->input('dir') === 'asc' ? 'asc' : 'desc';
        if ($sort === 'holder_id') {
            $q->orderBy(User::select('name')->whereColumn('users.id', 'assets.holder_id')->limit(1), $dir);
        } elseif ($sort === 'opd_id') {
            $q->orderBy(Opd::select('name')->whereColumn('opds.id', 'assets.opd_id')->limit(1), $dir);
        } else {
            $q->orderBy($sort, $dir);
        }

        return $q->orderBy('id');
    }

    public function dashboard(Request $r) {
        $dashboard = InventoryDashboard::metrics($r->user(), $this->query($r));
        return view('assets.overview', [
            'dashboard' => $dashboard,
            'categories' => $this->categories($r),
            'filterOpds' => $this->filterOpds($r),
            'total' => $dashboard['total'],
            'inactiveTotal' => $dashboard['inactive'],
            'value' => $dashboard['value'],
        ]);
    }

    public function index(Request $r) {
        $per = in_array($r->integer('per_page'), [10, 25, 50, 100]) ? $r->integer('per_page') : 10;

        return view('assets.index', [
            'categories' => $this->categories($r),
            'filterOpds' => $this->filterOpds($r),
            'assets' => $this->query($r)->paginate($per)->withQueryString(),
            'fields' => ['inventory_id', 'name', 'opd_id', 'holder_id', 'condition'],
        ]);
    }

    private function filterOpds(Request $r) {
        $actor = $r->user();
        // Match existing inventory visibility, including assets held across OPDs.
        return Opd::query()
            ->when(!$actor->admin(), fn($q) => $q->whereIn('id', Access::assets($actor)->select('opd_id')))
            ->orderBy('name')->get(['id', 'name']);
    }

    private function categories(Request $r) {
        $user = $r->user();
        $categories = AssetCategory::query();
        if (!$user->admin()) {
            // Keep unused master options and categories of accessible assets.
            // Do not expose labels used exclusively by assets outside the user's scope.
            $visible = Access::assets($user)->select('category_id');
            $categories->where(fn($q) => $q->whereDoesntHave('assets')
                ->orWhereIn('id', $visible));
        }

        return $categories->pluck('name')
            ->filter(fn($category) => $category !== '')
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function create(Request $r) {
        Access::manage($r->user());

        return view('assets.form', [
            'asset' => new Asset(),
            'categories' => AssetCategory::names(),
            'opds' => $r->user()->admin()
                ? Opd::all()
                : Opd::whereIn('id', $r->user()->opdIdsForFunctions(['manager']))->get()
        ]);
    }

    public function edit(Request $r, Asset $asset) {
        Access::manage($r->user(), $asset);
        abort_unless($asset->isOperational(), 422, 'Aset nonaktif tidak dapat diedit.');

        return view('assets.form', [
            'asset' => $asset,
            'categories' => AssetCategory::names()->push($asset->category)->unique()->sort()->values(),
            'opds' => Opd::whereKey($asset->opd_id)->get(),
        ]);
    }

    public function save(Request $r, ?Asset $asset = null) {
        Access::manage($r->user(), $asset);
        $rules = [];
        foreach (['inventory_id', 'code', 'name', 'category', 'brand', 'condition', 'location', 'unit'] as $k) {
            $rules[$k] = 'required|string|max:150';
        }
        foreach (['model', 'serial', 'imei', 'source', 'vendor', 'document'] as $k) {
            $rules[$k] = 'nullable|string|max:150';
        }
        foreach (['accessories', 'note'] as $k) {
            $rules[$k] = 'nullable|string|max:1500';
        }
        $rules['category'] = ['required', 'string', 'max:150', Rule::in(AssetCategory::names()->merge($asset ? [$asset->category] : [])->all())];
        $rules['serial'] = ['nullable', 'string', 'max:150', Rule::unique('assets')->ignore($asset?->id)];
        $rules['inventory_id'] = ['required', 'string', 'max:100', Rule::unique('assets')->ignore($asset?->id)];
        $rules['price'] = 'required|numeric|min:0|max:9999999999999999';
        $rules['acquired_at'] = 'required|date|before_or_equal:today';
        $rules['opd_id'] = 'required|exists:opds,id';
        $rules['condition'] = 'required|in:Baik,Rusak ringan,Rusak berat';
        $d = $r->validate($rules);
        if (!$r->user()->admin()) {
            abort_unless($r->user()->hasFunctionInOpd('manager', (int) $d['opd_id']), 403);
        }
        $map = $r->validate(['show_map_on_qr' => 'sometimes|boolean']);
        $photoData = $r->validate(AssetPhotos::rules());
        $photos = array_map([AssetPhotos::class, 'normalize'], $photoData['photos'] ?? []);
        $removePhotos = $photoData['remove_photos'] ?? [];
        $a = DB::transaction(function () use ($asset, $d, $r, $map, $photos, $removePhotos) {
            $registered = AssetCategory::where('name_key', AssetCategory::key($d['category']))->lockForUpdate()->first();
            if ($registered) {
                $d['category'] = $registered->name;
                $d['category_id'] = $registered->id;
            } elseif (!$asset || $asset->fresh()?->category !== $d['category']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['category' => 'Kategori tidak tersedia. Pilih kategori dari master data.']);
            }
            if ($asset) {
                $a = Asset::lockForUpdate()->findOrFail($asset->id);
                abort_unless($a->isOperational(), 422, 'Aset nonaktif tidak dapat diedit.');
                abort_if(
                    Bast::forAsset($a->id)->where('status', 'pending')->exists(),
                    422,
                    'Selesaikan/batalkan BAST sebelum mengedit aset.'
                );
                abort_unless($a->opd_id === (int) $d['opd_id'], 422, 'Unit Kerja pemilik tidak dapat diubah melalui edit.');
                $old = $a->toArray();
                $a->update([...$d, ...$map]);
            } else {
                $old = null;
                $a = Asset::create([...$d, ...$map, 'uuid' => (string) Str::uuid()]);
            }
            AssetPhotos::replace($a, $removePhotos, $photos);
            AssetHistory::create([
                'asset_id' => $a->id,
                'event' => $old ? 'updated' : 'registered',
                'snapshot' => ['before' => $old, 'after' => $a->toArray(), 'actor' => $r->user()->name]
            ]);
            Audit::create(['actor_id' => $r->user()->id, 'action' => 'asset.saved', 'data' => ['asset' => $a->id]]);

            return $a;
        });

        return redirect()->route('assets.show', $a)->with('success', 'Aset disimpan.');
    }

    public function photo(Request $r, Asset $asset, string $photo) {
        Access::view($r->user(), $asset);
        abort_unless(in_array($photo, $asset->photo_ids ?? [], true), 404);
        return response(AssetPhotos::bytes($asset->uuid, $photo), 200, [
            'Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $r, Asset $asset) {
        Access::view($r->user(), $asset);

        $asset->load(['opd', 'holder']);
        $actor = $r->user();
        $ownerAccess =
            $actor->admin() ||
            $actor->hasFunctionInOpd('manager', (int) $asset->opd_id) ||
            $actor->hasFunctionInOpd('responsible', (int) $asset->opd_id);
        $usageHistory = Bast::forAsset($asset->id)
            ->where('status', 'completed')
            ->when(!$ownerAccess, fn($q) => $q->where('user_id', $actor->id))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
        $changes = $ownerAccess
            ? $asset
                ->histories()
                ->whereNotIn('event', ['handover', 'return'])
                ->latest()
                ->limit(30)
                ->get()
            : collect();
        $view = $r->boolean('modal')
            ? ($r->boolean('fragment') ? 'assets.modal-fragment' : 'assets.modal')
            : 'assets.show';
        return response()
            ->view($view, compact('asset', 'usageHistory', 'changes'))
            ->header('Cache-Control', 'private, no-store');
    }

    /** Public verification only. Only expose allowlisted fields; resolve location from completed handover. */
    public function track(Request $r, string $uuid) {
        $verification = null;
        if (Str::isUuid($uuid)) {
            $asset = Asset::query()->with('opd:id,name')->where('uuid', strtolower($uuid))->first([
                'inventory_id', 'code', 'name', 'brand', 'model', 'serial', 'imei', 'acquired_at', 'opd_id', 'archived', 'lifecycle_state',
                'id', 'holder_id', 'show_map_on_qr',
            ]);
            if ($asset !== null) {
                $showLocation = $asset->isOperational() && $asset->show_map_on_qr;
                $location = $showLocation ? AssetCoordinates::currentOpd($asset) : null;
                // Public tracking is unauthenticated: never disclose complete device identifiers.
                $maskIdentifier = static function ($value): string {
                    $value = trim((string) $value);
                    if ($value === '') {
                        return '—';
                    }
                    $length = mb_strlen($value);
                    return $length > 4
                        ? str_repeat('•', $length - 4) . mb_substr($value, -4)
                        : str_repeat('•', $length);
                };
                $verification = [
                    'name' => $asset->name,
                    'active' => $asset->isOperational(),
                    'map' => $showLocation ? AssetCoordinates::maps($asset) : null,
                    'fields' => [
                        'ID inventaris' => $asset->inventory_id,
                        'Kode barang' => $asset->code,
                        'Merek' => $asset->brand ?: '—',
                        'Type' => $asset->model ?: '—',
                        'Serial Number' => $maskIdentifier($asset->serial),
                        'IMEI' => $maskIdentifier($asset->imei),
                        'Tahun perolehan' => $asset->acquired_at?->year ?? '—',
                        'Unit Kerja pemilik' => $asset->opd?->name ?? '—',
                        ...($location ? ['Lokasi aset saat ini' => $location->name] : []),
                    ],
                ];
            }
        }

        $policy = "default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'";
        if (isset($verification['map'])) {
            $policy .= '; frame-src ' . AssetCoordinates::MAP_FRAME_SOURCES;
        }

        return response()->view('assets.public-verification', compact('verification'), $verification === null ? 404 : 200)
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', $policy);
    }

    public function labels(Request $r) {
        $data = $r->validate([
            'ids' => 'required|array|min:1|max:100', 'ids.*' => 'integer|distinct',
            'format' => 'sometimes|in:official,compact',
        ]);
        $ids = $data['ids'];
        $assets = Access::assets($r->user())->whereIn('id', $ids)->get();
        abort_unless($assets->count() === count($ids), 403);

        if (AssetTracking::baseUrl() === null) {
            return response('Pencetakan diblokir: atur ASETRA_TRACKING_URL ke alamat HTTPS permanen, lalu bersihkan config cache. Jangan mencetak QR localhost.', 422)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return view(($data['format'] ?? 'official') === 'compact' ? 'assets.labels-compact' : 'assets.labels', compact('assets'));
    }

    public function export(Request $r) {
        return response()->streamDownload(
            function () use ($r) {
                $f = fopen('php://output', 'w');
                fwrite($f, "\xEF\xBB\xBF");
                fputcsv($f, self::FIELDS, ';', '"', '');
                foreach ($this->query($r)->cursor() as $a) {
                    $row = [];
                    foreach (self::FIELDS as $k) {
                        $v =
                            (string) ($k === 'opd_id'
                                ? $a->opd->name
                                : ($k === 'holder_id'
                                    ? $a->holder?->name
                                    : $a->getRawOriginal($k)));
                        $row[] = preg_match('/^[=+@-]/', $v) ? "'" . $v : $v;
                    }
                    fputcsv($f, $row, ';', '"', '');
                }
                fclose($f);
            },
            'inventaris.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
