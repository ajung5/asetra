<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssetCategoryController extends Controller {
    public function index(Request $r) {
        abort_unless($r->user()->admin(), 403);
        $q = $r->query('q', '');
        $q = is_string($q) ? mb_substr(trim($q), 0, 150) : '';
        $sort = 'name';
        $dir = $r->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array($r->integer('per_page'), [10, 25, 50, 100], true) ? $r->integer('per_page') : 10;
        $records = AssetCategory::query()->withCount('assets')
            ->when($q !== '', fn($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name', $dir)->orderBy('id')->paginate($perPage)->withQueryString();

        return view('admin.categories', compact('records', 'q', 'sort', 'dir', 'perPage'));
    }

    public function create(Request $r) {
        abort_unless($r->user()->admin(), 403);
        return view('admin.category-form', ['category' => new AssetCategory()]);
    }

    public function edit(Request $r, AssetCategory $category) {
        abort_unless($r->user()->admin(), 403);
        return view('admin.category-form', compact('category'));
    }

    public function save(Request $r, ?AssetCategory $category = null) {
        abort_unless($r->user()->admin(), 403);
        $name = trim($r->validate(['name' => 'required|string|max:150'])['name']);
        $key = AssetCategory::key($name);
        $unique = Rule::unique('asset_categories', 'name_key')->ignore($category?->id);
        validator(['name' => $key], ['name' => ['required', $unique]], [
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ])->validate();

        try {
            DB::transaction(function () use ($r, $category, $name, $key) {
                $record = $category ? AssetCategory::lockForUpdate()->findOrFail($category->id) : new AssetCategory();
                $old = $record->exists ? $record->name : null;
                $record->fill(['name' => $name, 'name_key' => $key])->save();
                $affected = 0;
                if ($old !== null && $old !== $name) {
                    // Include historical spellings of the same master category, without touching snapshots.
                    $labels = Asset::distinct()->pluck('category')
                        ->filter(fn($label) => AssetCategory::key($label) === AssetCategory::key($old))
                        ->values()->all();
                    $affected = Asset::whereIn('category', $labels)->update(['category' => $name]);
                }
                Audit::create([
                    'actor_id' => $r->user()->id,
                    'action' => $old === null ? 'asset-category.created' : 'asset-category.updated',
                    'data' => ['category_id' => $record->id, 'before' => $old, 'after' => $name, 'assets_updated' => $affected],
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama kategori sudah terdaftar.']);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Kategori aset disimpan.');
    }
}
