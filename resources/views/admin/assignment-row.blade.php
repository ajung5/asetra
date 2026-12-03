<div class="border rounded-xl p-4 space-y-3" data-assignment-row>
    <label>Unit Kerja tambahan<select name="assignments[{{ $index }}][opd_id]" required>
            <option value="">Pilih Unit Kerja</option>
            @foreach ($opds as $o)
                <option value="{{ $o->id }}" @selected((string) ($assignment['opd_id'] ?? '') === (string) $o->id)>{{ $o->name }}</option>
            @endforeach
        </select></label>
    <label>Jabatan pada Unit Kerja ini<input name="assignments[{{ $index }}][position]" maxlength="150" required
            value="{{ $assignment['position'] ?? '' }}" placeholder="Contoh: Plt. Camat"></label>
    <div class="flex flex-wrap gap-3">
        @foreach (['manager' => 'Pengelola', 'holder' => 'Pengguna', 'responsible' => 'Penanggung jawab'] as $key => $label)
            <label class="flex items-center gap-2"><input type="checkbox" class="!w-auto"
                    name="assignments[{{ $index }}][functions][]" value="{{ $key }}"
                    @checked(in_array($key, (array) ($assignment['functions'] ?? []), true))>{{ $label }}</label>
        @endforeach
    </div>
    <button type="button" class="btn" data-remove-assignment>Hapus penugasan</button>
</div>
