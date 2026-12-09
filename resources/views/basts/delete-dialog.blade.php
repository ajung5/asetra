<dialog class="bast-delete-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
    <div class="p-5 space-y-4">
        <h2 id="{{ $dialogId }}-title" class="text-xl font-semibold">{{ $dialogTitle }}</h2>
        <p>{{ $message }}</p>
        @if ($dialogId === 'bast-bulk-dialog')
            <p id="bast-dialog-count" class="font-semibold" aria-live="polite"></p>
        @endif
        <p class="text-sm text-slate-500">Untuk dokumen resmi yang telah ditandatangani, pastikan penghapusan diizinkan
            dan arsip sesuai retensi telah diamankan.</p>
        <label>Alasan penghapusan
            <textarea name="reason" required minlength="5" maxlength="1000" rows="3"></textarea>
        </label>
        <label>Ketik <strong>{{ $phrase }}</strong><input name="confirmation" required autocomplete="off"
                pattern="{{ $phrase }}"></label>
        <label>Password Admin
            <input type="password" name="password" required maxlength="1024" autocomplete="current-password">
        </label>
        <p class="text-sm text-slate-500">Password wajib diverifikasi ulang untuk setiap tindakan.</p>
        <div class="flex flex-wrap justify-end gap-2">
            <button type="button" class="btn" data-bast-close>Batal</button>
            <button type="submit" class="btn bast-danger-solid">{{ $dialogId === 'bast-reset-dialog' ? 'Konfirmasi reset lokal' : 'Konfirmasi penghapusan' }}</button>
        </div>
    </div>
</dialog>
