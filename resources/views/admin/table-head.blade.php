@foreach ($fields as $field => $label)
    <th aria-sort="{{ $sort === $field ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
        <a
            href="{{ route($listRoute, ['q' => $q, 'per_page' => $perPage, 'sort' => $field, 'dir' => $sort === $field && $dir === 'asc' ? 'desc' : 'asc']) }}">{{ $label }}
            {{ $sort === $field ? ($dir === 'asc' ? '↑' : '↓') : '↕' }}</a>
    </th>
@endforeach
