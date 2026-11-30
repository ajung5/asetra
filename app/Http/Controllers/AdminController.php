<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->admin(), 403);

        return view('admin.index', ['users' => User::with('opd')->paginate(10), 'opds' => Opd::all(), 'audits' => Audit::latest()->limit(30)->get()]);
    }

    public function user(Request $r)
    {
        abort_unless($r->user()->admin(), 403);
        $d = $r->validate(['id' => 'nullable|exists:users,id', 'name' => 'required|string|max:150', 'email' => ['required', 'email', Rule::unique('users')->ignore($r->input('id'))], 'password' => [$r->filled('id') ? 'nullable' : 'required', Password::min(12)->mixedCase()->numbers()], 'role' => 'required|in:admin,user', 'functions' => 'nullable|array', 'functions.*' => 'in:manager,holder,responsible', 'opd_id' => 'required|exists:opds,id', 'nip' => 'nullable|string|max:30', 'position' => 'nullable|string|max:150', 'active' => 'required|boolean']);
        if ((int) ($d['id'] ?? 0) === $r->user()->id) {
            abort_unless($d['role'] === 'admin' && $d['active'], 422, 'Akun admin aktif sendiri tidak boleh diturunkan.');
        }$u = isset($d['id']) ? User::findOrFail($d['id']) : new User;
        unset($d['id']);
        if (empty($d['password'])) {
            unset($d['password']);
        }$d['functions'] = $d['functions'] ?? [];
        if ($u->exists && ($u->opd_id != (int) $d['opd_id'] || ! $d['active'])) {
            abort_if(Asset::where('holder_id', $u->id)->exists() || Bast::where('status', 'pending')->where(fn ($q) => $q->where('manager_id', $u->id)->orWhere('user_id', $u->id)->orWhere('responsible_id', $u->id))->exists(), 422, 'Selesaikan penugasan aset dan BAST terlebih dahulu.');
        }$u->fill($d)->save();
        Audit::create(['actor_id' => $r->user()->id, 'action' => 'user.saved', 'data' => ['user' => $u->id]]);

        return back()->with('success', 'Akun disimpan.');
    }

    public function opd(Request $r)
    {
        abort_unless($r->user()->admin(), 403);
        $d = $r->validate(['id' => 'nullable|exists:opds,id', 'name' => 'required|string|max:150', 'address' => 'required|string|max:400', 'phone' => 'nullable|string|max:100']);
        $o = isset($d['id']) ? Opd::findOrFail($d['id']) : new Opd;
        unset($d['id']);
        $o->fill($d)->save();
        Audit::create(['actor_id' => $r->user()->id, 'action' => 'opd.saved', 'data' => ['opd' => $o->id]]);

        return back();
    }

    public function profile()
    {
        return view('auth.profile');
    }

    public function password(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()]]);
        $r->user()->update(['password' => $d['password']]);
        $r->session()->regenerate();

        return back()->with('success','Kata sandi diperbarui.');
    }
}
