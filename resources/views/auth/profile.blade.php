@extends('layout')
@section('content')
    @php($person = auth()->user())
    <div class="flex flex-wrap justify-between items-start gap-3 mb-5">
        <div><h1>Profil & kata sandi</h1><p class="text-slate-400">Kelola informasi akun dan keamanan akses Anda.</p></div>
        <a class="btn h-fit" href="{{ route('assets.index') }}"><x-icon name="arrow-left" />Kembali</a>
    </div>
    <div class="asetra-account-grid">
        <section class="panel space-y-4" aria-labelledby="profile-details-title">
            <div class="asetra-account-heading">
                <span class="dark-iconbox" aria-hidden="true"><x-icon name="users" /></span>
                <div><h2 id="profile-details-title">Informasi profil</h2><p>Perbarui nama akun Anda.</p></div>
            </div>
            <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf @method('PUT')
                <label>Nama lengkap<input type="text" name="name" maxlength="150" required autocomplete="name" value="{{ old('name', $person->name) }}"></label>
                <label>Konfirmasi kata sandi saat ini<input type="password" name="current_password" required autocomplete="current-password"></label>
                <button type="submit" class="btn primary">Simpan profil</button>
            </form>
            <div class="asetra-account-meta">
                <h3>Data kepegawaian & akses</h3>
                <p>Perubahan data resmi dan kewenangan dilakukan oleh Admin.</p>
                <dl>
                    <div><dt>Email login</dt><dd>{{ $person->email }}</dd></div>
                    <div><dt>NIP</dt><dd>{{ $person->nip ?: '—' }}</dd></div>
                    <div><dt>Jabatan</dt><dd>{{ $person->position ?: '—' }}</dd></div>
                    <div><dt>Unit Kerja</dt><dd>{{ $person->opd?->name ?? '—' }}</dd></div>
                    <div><dt>Role</dt><dd>{{ $person->admin() ? 'Admin' : 'User' }}</dd></div>
                    <div><dt>Fungsi</dt><dd>{{ implode(', ', array_map(fn($function) => ['manager'=>'Pengelola','holder'=>'Pengguna','responsible'=>'Penanggung jawab'][$function] ?? $function, $person->functions ?? [])) ?: '—' }}</dd></div>
                </dl>
            </div>
        </section>
        <section class="panel space-y-4" aria-labelledby="profile-password-title">
            <div class="asetra-account-heading">
                <span class="dark-iconbox blue" aria-hidden="true"><x-icon name="shield" /></span>
                <div><h2 id="profile-password-title">Keamanan akun</h2><p>Ganti kata sandi secara berkala sesuai kebutuhan.</p></div>
            </div>
            <form method="post" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf @method('PUT')
                <label>Kata sandi saat ini<input type="password" name="current_password" required autocomplete="current-password"></label>
                <label>Kata sandi baru<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"><small class="text-slate-400">{{ App\Services\PasswordPolicy::HELP }}</small></label>
                <label>Konfirmasi kata sandi baru<input type="password" name="password_confirmation" minlength="12" maxlength="72" required autocomplete="new-password"></label>
                <button class="btn primary" type="submit">Simpan kata sandi</button>
            </form>
        </section>
    </div>
@endsection
