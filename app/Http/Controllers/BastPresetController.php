<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\BastPreset;
use App\Services\BastPresetPreview;
use App\Services\BastPresetText;
use App\Services\BastPresetWord;
use App\Services\BastRichPreset;
use App\Services\BastRichWord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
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

    private function validatedContent(Request $request): array
    {
        $data = $request->validate([
            'asset_scope' => 'required|in:single,multiple',
            'name' => 'required|string|max:150',
            'active' => 'required|boolean',
        ]);
        $mode = $request->validate(['template_mode' => 'nullable|in:legacy,rich'])['template_mode'] ?? 'legacy';
        if ($mode === 'rich') {
            $rich = $request->validate([
                'rich_html' => 'required|string|max:'.BastRichPreset::MAX_BYTES,
                'append_assets' => 'required|boolean',
                'append_photos' => 'required|boolean',
            ]);
            $data['content'] = BastRichPreset::validate($rich['rich_html'], $data['asset_scope'], (bool) $rich['append_assets'], (bool) $rich['append_photos']);
        } else {
            $data['content'] = $this->validatedText($request->input('content'));
        }

        return $data;
    }

    private function validatedText(mixed $content): array
    {
        $data = Validator::make(['content' => $content], [
            'content' => 'required|array:title,opening,transfer,terms,closing',
            'content.title' => 'required|string|max:500',
            'content.opening' => 'required|string|max:1000',
            'content.transfer' => 'required|string|max:1000',
            'content.terms' => 'nullable|string|max:12000',
            'content.closing' => 'required|string|max:1000',
        ])->validate();
        foreach ($data['content'] as $field => $value) {
            if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $value ?? '')) {
                throw ValidationException::withMessages(['content.'.$field => 'Redaksi memuat karakter kontrol yang tidak didukung.']);
            }
            preg_match_all('/\{[^{}]+\}/u', $value ?? '', $matches);
            $unknown = array_diff($matches[0], BastPresetText::TOKENS);
            if ($unknown) {
                throw ValidationException::withMessages(['content.'.$field => 'Placeholder tidak dikenal: '.implode(', ', $unknown)]);
            }
        }
        if (! str_contains($data['content']['opening'], '{tanggal}')) {
            throw ValidationException::withMessages(['content.opening' => 'Paragraf pembuka wajib memuat placeholder {tanggal}.']);
        }
        $data['content']['terms'] = $data['content']['terms'] ?? '';

        return $data['content'];
    }

    public function exportWord(Request $request, string $type, BastPresetWord $word): Response
    {
        $this->authorizeType($request, $type);
        $content = $this->validatedText($request->input('content'));
        $name = 'Redaksi-Preset-'.($type === 'return' ? 'BAP' : 'BAST').'.docx';

        return response($word->export($content), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function importWord(Request $request, string $type, BastPresetWord $word, ?BastPreset $preset = null): RedirectResponse
    {
        $this->authorizeType($request, $type, $preset);
        $request->validate([
            'preset_word' => 'required|file|extensions:docx|mimetypes:application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip|max:2048',
        ]);
        $content = $this->validatedText($word->import($request->file('preset_word')));
        // Import only fills the form. An explicit Save creates a revision and audit event.
        $input = $request->only(['name', 'asset_scope', 'active']);
        $input['content'] = $content;
        $input['template_mode'] = 'legacy';
        $target = $preset
            ? route('admin.bast-presets.edit', [$type, $preset])
            : route('admin.bast-presets.create', $type);

        return redirect($target)->withInput($input)->with('success', 'Redaksi Word dimuat. Periksa preview PDF, kemudian simpan preset.');
    }

    public function importRichWord(Request $request, string $type, BastRichWord $word): JsonResponse
    {
        $this->authorizeType($request, $type);
        $request->validate([
            'preset_word' => 'required|file|extensions:docx|mimetypes:application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip|max:2048',
        ]);
        return response()->json(['html' => $word->import($request->file('preset_word'))])
            ->header('Cache-Control', 'private, no-store');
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

    public function previewForm(Request $request, string $type): Response
    {
        $this->authorizeType($request, $type);
        $data = $this->validatedContent($request);

        return BastPresetPreview::response($type, $data['asset_scope'], new BastPreset([...$data, 'type' => $type]));
    }

    public function save(Request $request, string $type, ?BastPreset $preset = null): RedirectResponse
    {
        $this->authorizeType($request, $type, $preset);
        $data = $this->validatedContent($request);
        DB::transaction(function () use ($request, $type, $preset, $data) {
            $record = $preset ? BastPreset::where('type', $type)->lockForUpdate()->findOrFail($preset->id) : new BastPreset;
            if ($record->default_key !== null && ($data['asset_scope'] !== $record->asset_scope || ! $data['active'])) {
                throw ValidationException::withMessages(['asset_scope' => 'Preset bawaan harus tetap aktif dan kategori jumlah asetnya tidak dapat diubah.']);
            }
            $before = $record->exists ? $record->documentSnapshot() : null;
            $record->fill([...$data, 'type' => $type, 'revision' => $record->exists ? $record->revision + 1 : 1])->save();
            Audit::create([
                'actor_id' => $request->user()->id,
                'action' => $before ? 'bast-preset.updated' : 'bast-preset.created',
                'data' => ['preset_id' => $record->id, 'type' => $type, 'asset_scope' => $record->asset_scope, 'revision' => $record->revision, 'active' => $record->active],
            ]);
        });

        return redirect()->route('admin.bast-presets.index', $type)->with('success', 'Preset dokumen berhasil disimpan.');
    }
}
