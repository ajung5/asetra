<form action="{{ route($listRoute) }}" method="get" class="p-5 flex flex-wrap items-end gap-3">
    <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir"
        value="{{ $dir }}">
    <label class="flex-1 min-w-48">Pencarian<input name="q" placeholder="{{ $placeholder }}"
            value="{{ $q }}"></label>
    <label>Per halaman<select name="per_page">
            @foreach ([10, 25, 50, 100] as $n)
                <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
            @endforeach
        </select></label>
    <button class="btn primary">Terapkan</button><a class="btn" href="{{ route($listRoute) }}">Reset</a>
</form>
