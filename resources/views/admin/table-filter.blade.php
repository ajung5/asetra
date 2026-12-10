<form action="{{ route($listRoute) }}" method="get" class="p-5 asetra-filter-toolbar">
    <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir"
        value="{{ $dir }}">
    <label class="asetra-filter-search">Pencarian<input name="q" placeholder="{{ $placeholder }}"
            value="{{ $q }}"></label>
    <label class="asetra-filter-page-size">Per halaman<select name="per_page">
            @foreach ([10, 25, 50, 100] as $n)
                <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
            @endforeach
        </select></label>
    <div class="asetra-filter-actions">
        <button class="btn primary">Terapkan</button>
        <a class="btn" href="{{ route($listRoute) }}">Reset</a>
    </div>
</form>
