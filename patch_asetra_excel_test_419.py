#!/usr/bin/env python3
"""Asetra: perbaikan lingkungan test dan HTTP 419 pada ExcelImportTest.
Pasang setelah patch impor Excel. Tidak menonaktifkan CSRF aplikasi.
Letakkan sejajar artisan, lalu: python3 patch_asetra_excel_test_419.py
Opsi --check hanya memeriksa file tanpa mengubahnya.
"""
import argparse
import base64
from datetime import datetime
import hashlib
import json
import os
from pathlib import Path
import shutil
import stat
import tempfile
import zlib

PAYLOAD = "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"

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true', help='Periksa kompatibilitas tanpa menulis file')
    args = parser.parse_args()
    root = Path(__file__).resolve().parent
    if not (root/'artisan').is_file() or not (root/'composer.json').is_file():
        raise SystemExit('Letakkan patch di root project Asetra, sejajar artisan.')
    entries = json.loads(zlib.decompress(base64.b64decode(PAYLOAD)))
    changes = []
    for entry in entries:
        path = root/entry['path']
        if path.is_symlink() or not path.resolve().is_relative_to(root):
            raise SystemExit('Path tidak aman: '+entry['path'])
        data = entry['content'].encode('utf-8')
        mode = 0o644
        if path.exists():
            if not path.is_file():
                raise SystemExit('Bukan file biasa: '+entry['path'])
            old = path.read_bytes()
            if old == data:
                continue
            if hashlib.sha256(old).hexdigest() != entry['old_sha256']:
                raise SystemExit('File telah berubah: '+entry['path']+'. Patch dihentikan sebelum menulis. Jangan menimpa perubahan lokal; sesuaikan patch dengan revisi Anda.')
            mode = stat.S_IMODE(path.stat().st_mode)
        elif entry['old_sha256'] is not None:
            raise SystemExit('File dasar hilang: '+entry['path'])
        changes.append((path, data, mode))
    if args.check:
        print('Kompatibel. %d file akan diperbarui.' % len(changes))
        return
    backup_root = root/'.asetra-patch-backups'
    if backup_root.is_symlink():
        raise SystemExit('Folder backup tidak boleh symlink.')
    backup = backup_root/datetime.now().strftime('%Y%m%d-%H%M%S-%f')
    written = []
    try:
        for path, data, mode in changes:
            original = backup/path.relative_to(root) if path.exists() else None
            if original is not None:
                original.parent.mkdir(parents=True, exist_ok=True)
                shutil.copy2(path, original)
            path.parent.mkdir(parents=True, exist_ok=True)
            fd, tmp = tempfile.mkstemp(prefix='.asetra-patch-', dir=path.parent)
            try:
                with os.fdopen(fd, 'wb') as handle:
                    handle.write(data)
                os.chmod(tmp, mode)
                os.replace(tmp, path)
                written.append((path, original))
            finally:
                if os.path.exists(tmp):
                    os.unlink(tmp)
    except BaseException:
        for path, original in reversed(written):
            if original is None:
                path.unlink(missing_ok=True)
            else:
                shutil.copy2(original, path)
        raise
    print('Selesai: %d file diperbarui. Database tidak diubah.' % len(changes))
    if backup.exists():
        print('Backup: '+str(backup))
    print('Langkah berikutnya:')
    print('  php artisan test --filter=ExcelImportTest')
    print('  php artisan test')
    print('Panduan: docs/FIX_EXCEL_TEST_419.md. Jangan commit .asetra-patch-backups.')

if __name__ == '__main__':
    main()
