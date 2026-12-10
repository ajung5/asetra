<form method="post" action="{{ route('admin.user') }}" class="grid md:grid-cols-2 gap-4">
    @csrf<input type="hidden" name="id" value="{{ $person->id }}">
    @foreach (['name' => 'Nama', 'email' => 'Email', 'nip' => 'NIP', 'position' => 'Jabatan'] as $k => $l)
        <label>{{ $l }}<input name="{{ $k }}" value="{{ old($k, $person->$k) }}"
                {{ in_array($k, ['name', 'email']) ? 'required' : '' }}></label>
    @endforeach
    <label>
        Kata sandi {{ $person->exists ? '(kosong = tetap)' : '' }}<input type="password" name="password" minlength="12" maxlength="72"
            autocomplete="new-password" {{ !$person->exists ? 'required' : '' }}><small class="text-slate-400">{{ App\Services\PasswordPolicy::HELP }}</small></label><label>Role<select
            name="role">
            <option value="user" @selected(old('role', $person->role ?? 'user') === 'user')>User</option>
            <option value="admin" @selected(old('role', $person->role) === 'admin')>Admin</option>
        </select></label><div data-opd-picker>
        <label>Cari Unit Kerja utama<input type="search" data-opd-search placeholder="Ketik nama atau ID Unit Kerja" autocomplete="off"></label>
        <label>Unit Kerja utama<select name="opd_id" data-opd-select required>
            @foreach ($opds as $o)
                <option value="{{ $o->id }}" @selected((string) old('opd_id', $person->opd_id) === (string) $o->id)>{{ $o->name }}</option>
            @endforeach
        </select>
        </label><small class="text-slate-500" data-opd-status role="status" aria-live="polite"></small>
    </div><label>Status<select name="active">
            <option value="1" @selected((string) old('active', $person->exists ? (int) $person->active : 1) === '1')>Aktif</option>
            <option value="0" @selected((string) old('active', $person->exists ? (int) $person->active : 1) === '0')>Nonaktif</option>
        </select></label>
    <div class="md:col-span-2 flex flex-wrap gap-3">
        @foreach (['manager' => 'Pengelola', 'holder' => 'Pengguna', 'responsible' => 'Penanggung jawab'] as $k => $l)
            <label class="flex items-center gap-2"><input class="!w-auto" type="checkbox" name="functions[]"
                    value="{{ $k }}" @checked(in_array($k, (array) old('functions', session()->hasOldInput() ? [] : $person->functions ?? []), true))>{{ $l }}</label>
        @endforeach
    </div>@include('admin.additional-assignments')<button class="btn primary">Simpan akun</button>
</form>
