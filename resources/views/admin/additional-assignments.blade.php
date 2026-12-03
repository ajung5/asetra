<section class="md:col-span-2 border-t pt-4 space-y-3">
    <h2 class="text-xl font-semibold">Penugasan Unit Kerja tambahan / Plt.</h2>
    <p class="text-sm text-slate-500">Satu akun, beberapa Unit Kerja. Tentukan jabatan dan fungsi setiap Unit Kerja tambahan secara
        terpisah. NIP boleh kosong.</p>
    <input type="hidden" name="assignments_present" value="1">
    @php(
    $assignments = old(
        'assignments',
        $person->exists && !session()->hasOldInput()
            ? $person->additionalAssignments()->get()->map->only(['opd_id', 'position', 'functions'])->all()
            : []
    )
)
    <div id="additional-opd-rows" class="space-y-3">
        @foreach ($assignments as $index => $assignment)
            @include('admin.assignment-row', ['index' => $index, 'assignment' => $assignment])
        @endforeach
    </div>
    <button type="button" class="btn" id="add-opd-assignment">+ Tambah penugasan</button>
    <template id="opd-assignment-template">@include('admin.assignment-row', ['index' => '__INDEX__', 'assignment' => []])</template>
</section>
<script>
    (() => {
        const rows = document.getElementById('additional-opd-rows');
        const tpl = document.getElementById('opd-assignment-template');
        let next = Date.now();
        document.getElementById('add-opd-assignment').addEventListener('click', () => {
            if (rows.children.length >= 20) return;
            rows.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__INDEX__', String(next++)));
        });
        rows.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-assignment]');
            if (button) button.closest('[data-assignment-row]').remove();
        });
    })();
</script>
