<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\BastPreset;
use App\Services\BastPresetPreview;
use App\Services\BastPresetText;
use App\Services\BastPdf;
use App\Services\BastWordPreset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BastPresetController extends Controller
{
    private function authorizeType(Request $request, string $type, ?BastPreset $preset = null): void
    {
        abort_unless($request->user()->admin(), 403);
        abort_unless(in_array($type, ['handover', 'return'], true) && (! $preset || $preset->type === $type), 404);
    }

    public function index(Request $request, string $type): View
    {
        $this->authorizeType($request, $type);
        $filters = $request->validate(['q' => 'nullable|string|max:150', 'asset_scope' => 'nullable|in:single,multiple']);
        $search = $filters['q'] ?? '';
        $scope = $filters['asset_scope'] ?? '';
        $records = BastPreset::where('type', $type)
            ->when($scope !== '', fn ($q) => $q->where('asset_scope', $scope))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderByRaw('CASE WHEN default_key IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('active')->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.bast-presets', compact('type', 'records', 'search', 'scope'));
    }

    public function create(Request $request, string $type): View
    {
        $this->authorizeType($request, $type);
        $scope = $request->validate(['asset_scope' => 'nullable|in:single,multiple'])['asset_scope'] ?? 'single';
        $preset = new BastPreset(['type' => $type, 'asset_scope' => $scope, 'active' => true, 'content' => BastPresetText::defaults($type)]);

        return view('admin.bast-preset-form', compact('type', 'preset'));
    }

    public function edit(Request $request, string $type, BastPreset $preset): View
    {
        $this->authorizeType($request, $type, $preset);

        return view('admin.bast-preset-form', compact('type', 'preset'));
    }

    private function validatedMetadata(Request $request): array
    {
        return $request->validate([
            'asset_scope' => 'required|in:single,multiple',
            'name' => 'required|string|max:150',
            'active' => 'required|boolean',
            'preset_word' => 'nullable|file|extensions:docx|mimetypes:application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip|max:2048',
            'content' => 'prohibited',
            'rich_html' => 'prohibited',
            'template_mode' => 'prohibited',
        ]);
    }

    private function checkMetadata(array $data, ?BastPreset $preset, bool $hasFile): void
    {
        if ($preset?->default_key !== null && ($data['asset_scope'] !== $preset->asset_scope || ! $data['active'])) {
            throw ValidationException::withMessages(['asset_scope' => 'Preset bawaan harus tetap aktif dan kategori jumlah asetnya tidak dapat diubah.']);
        }
        if (! $hasFile && (! $preset || $data['asset_scope'] !== $preset->asset_scope)) {
            throw ValidationException::withMessages(['preset_word' => 'Unggah template Word yang sesuai kategori jumlah aset.']);
        }
    }

    public function preview(Request $request, string $type, BastPreset $preset): Response
    {
        $this->authorizeType($request, $type, $preset);

        return BastPresetPreview::response($type, $preset->asset_scope, $preset->usesOriginalLayout() ? null : $preset);
    }

    public function previewStandard(Request $request, string $type, string $scope): Response
    {
        $this->authorizeType($request, $type);
        abort_unless(array_key_exists($scope, BastPreset::ASSET_SCOPES), 404);

        $standard = BastPreset::standard($type, $scope);

        return BastPresetPreview::response($type, $scope, $standard && ! $standard->usesOriginalLayout() ? $standard : null);
    }

    public function previewForm(Request $request, string $type, ?BastPreset $preset = null): Response
    {
        $this->authorizeType($request, $type, $preset);
        $data = $this->validatedMetadata($request);
        $this->checkMetadata($data, $preset, $request->hasFile('preset_word'));
        if (! $request->hasFile('preset_word')) {
            return $this->preview($request, $type, $preset);
        }
        $content = BastWordPreset::fromUpload($request->file('preset_word'));

        return BastPresetPreview::response($type, $data['asset_scope'], new BastPreset([
            'type' => $type, 'name' => $data['name'], 'asset_scope' => $data['asset_scope'], 'content' => $content,
        ]));
    }

    public function save(Request $request, string $type, ?BastPreset $preset = null): RedirectResponse
    {
        $this->authorizeType($request, $type, $preset);
        $data = $this->validatedMetadata($request);
        $hasFile = $request->hasFile('preset_word');
        $this->checkMetadata($data, $preset, $hasFile);
        unset($data['preset_word']);
        $content = null;
        if ($hasFile) {
            $content = BastWordPreset::fromUpload($request->file('preset_word'));
            // Validate the exact uploaded Word and its rendering on dummy data before saving a revision.
            $sample = BastPresetPreview::sample($type, $data['asset_scope'], new BastPreset([
                'type' => $type, 'asset_scope' => $data['asset_scope'], 'name' => $data['name'], 'content' => $content,
            ]));
            BastPdf::make($sample)->output();
        }
        DB::transaction(function () use ($request, $type, $preset, $data, $content, $hasFile) {
            $record = $preset ? BastPreset::where('type', $type)->lockForUpdate()->findOrFail($preset->id) : new BastPreset;
            $this->checkMetadata($data, $record->exists ? $record : null, $hasFile);
            $before = $record->exists ? $record->documentSnapshot() : null;
            $revision = $record->exists ? $record->revision + ($hasFile ? 1 : 0) : 1;
            $record->fill([...$data, 'type' => $type, 'revision' => $revision]);
            if ($hasFile) {
                $record->content = $content;
            }
            $record->save();
            Audit::create([
                'actor_id' => $request->user()->id,
                'action' => $before ? 'bast-preset.updated' : 'bast-preset.created',
                'data' => ['preset_id' => $record->id, 'type' => $type, 'asset_scope' => $record->asset_scope, 'revision' => $record->revision, 'active' => $record->active],
            ]);
        });

        return redirect()->route('admin.bast-presets.index', $type)->with('success', 'Preset dokumen berhasil disimpan.');
    }
}
