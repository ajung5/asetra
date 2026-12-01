<form method="post" action="{{ route('admin.opd') }}" class="space-y-3">@csrf<input type="hidden" name="id"
        value="{{ $opd->id }}"><label>Nama OPD<input name="name" required
            value="{{ old('name', $opd->name) }}"></label><label>Alamat kop
        <textarea name="address" required>{{ old('address', $opd->address) }}</textarea>
    </label><label>Telepon / faks<input name="phone" value="{{ old('phone', $opd->phone) }}"></label><button
        class="btn">Simpan OPD</button></form>
