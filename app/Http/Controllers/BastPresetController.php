<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\BastPreset;
use App\Services\BastPresetText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $search = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $records = BastPreset::where('type', $type)
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderByDesc('active')->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.bast-presets', compact('type', 'records', 'search'));
    }

    public function create(Request $request, string $type): View
    {
        $this->authorizeType($request, $type);
        $preset = new BastPreset(['type' => $type, 'active' => true, 'content' => BastPresetText::defaults($type)]);

        return view('admin.bast-preset-form', compact('type', 'preset'));
    }

    public function edit(Request $request, string $type, BastPreset $preset): View
    {
        $this->authorizeType($request, $type, $preset);

        return view('admin.bast-preset-form', compact('type', 'preset'));
    }

    public function save(Request $request, string $type, ?BastPreset $preset = null): RedirectResponse
    {
        $this->authorizeType($request, $type, $preset);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'active' => 'required|boolean',
            'content' => 'required|array:title,opening,transfer,terms,closing',
            'content.title' => 'required|string|max:500',
            'content.opening' => 'required|string|max:1000',
            'content.transfer' => 'required|string|max:1000',
            'content.terms' => 'nullable|string|max:12000',
            'content.closing' => 'required|string|max:1000',
        ]);
        foreach ($data['content'] as $field => $value) {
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
        DB::transaction(function () use ($request, $type, $preset, $data) {
            $record = $preset ? BastPreset::where('type', $type)->lockForUpdate()->findOrFail($preset->id) : new BastPreset;
            $before = $record->exists ? $record->documentSnapshot() : null;
            $record->fill([...$data, 'type' => $type, 'revision' => $record->exists ? $record->revision + 1 : 1])->save();
            Audit::create([
                'actor_id' => $request->user()->id,
                'action' => $before ? 'bast-preset.updated' : 'bast-preset.created',
                'data' => ['preset_id' => $record->id, 'type' => $type, 'revision' => $record->revision, 'active' => $record->active],
            ]);
        });

        return redirect()->route('admin.bast-presets.index', $type)->with('success', 'Preset dokumen berhasil disimpan.');
    }
}
