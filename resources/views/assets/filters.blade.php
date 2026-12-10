<form method="get" action="{{ route($filterRoute) }}" class="dark-filter asetra-filter-toolbar">
    <label class="asetra-filter-search">Pencarian
        <input name="q" placeholder="Nama, ID, serial, IMEI, kategori, pengguna" value="{{ request('q') }}">
    </label>
    <div class="opd-filter-field" data-opd-picker>
        <label for="inventory-filter-opd" data-opd-label>Unit Kerja pemilik</label>
        <select id="inventory-filter-opd" name="opd_id" data-opd-select>
            <option value="">Semua Unit Kerja</option>
            @if (request()->filled('opd_id') && !$filterOpds->contains('id', request()->integer('opd_id')))
                <option value="{{ request()->integer('opd_id') }}" selected hidden>Unit Kerja tidak tersedia</option>
            @endif
            @foreach ($filterOpds as $opd)
                <option value="{{ $opd->id }}" @selected(request()->integer('opd_id') === (int) $opd->id)>{{ $opd->name }}</option>
            @endforeach
        </select>
    </div>
    <label>Kategori<select name="category">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
        @endforeach
    </select></label>
    <label>Status<select name="status">
        <option value="">Semua</option>
        <option value="available" @selected(request('status') === 'available')>Tersedia</option>
        <option value="used" @selected(request('status') === 'used')>Digunakan</option>
    </select></label>
    <label>Lifecycle<select name="lifecycle">
        <option value="all" @selected(request('lifecycle', 'all') === 'all')>Semua lifecycle</option>
        @foreach (App\Services\AssetLifecycle::STATES as $state => $label)
            <option value="{{ $state }}" @selected(request('lifecycle', 'all') === $state)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Kondisi<select name="condition">
        <option value="">Semua</option>
        @foreach (['Baik', 'Rusak ringan', 'Rusak berat'] as $c)
            <option @selected(request('condition') === $c)>{{ $c }}</option>
        @endforeach
    </select></label>
    @if ($showPerPage)
        <label class="asetra-filter-page-size">Per halaman<select name="per_page">
            @foreach ([10, 25, 50, 100] as $n)
                <option @selected(request('per_page', 10) == $n)>{{ $n }}</option>
            @endforeach
        </select></label>
    @endif
    <div class="asetra-filter-actions">
        <button class="btn primary" type="submit">Terapkan</button>
        <a class="btn" href="{{ route($filterRoute) }}">Reset</a>
    </div>
</form>
