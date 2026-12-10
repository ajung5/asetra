<div class="border rounded-xl p-4 space-y-3" data-assignment-row>
    <div data-opd-picker>
        <label>Cari Unit Kerja tambahan<input type="search" data-opd-search placeholder="Ketik nama atau ID Unit Kerja" autocomplete="off"></label>
        <label>Unit Kerja tambahan<select name="assignments[{{ $index }}][opd_id]" data-opd-select required>
            <option value="">Pilih Unit Kerja</option>
            @foreach ($opds as $o)
                <option value="{{ $o->id }}" @selected((string) ($assignment['opd_id'] ?? '') === (string) $o->id)>{{ $o->name }}</option>
            @endforeach
        </select></label>
        <small class="text-slate-500" data-opd-status role="status" aria-live="polite"></small>
    </div>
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
