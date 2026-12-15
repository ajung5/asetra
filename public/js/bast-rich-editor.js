(() => {
    'use strict';
    const form = document.getElementById('bast-preset-form');
    if (!form) return;
    const rich = document.getElementById('bast-rich-section');
    const legacy = document.getElementById('bast-legacy-section');
    const textarea = document.getElementById('bast-rich-html');
    const feedback = document.getElementById('bast-rich-feedback');
    const assets = document.getElementById('bast-append-assets');
    const photos = document.getElementById('bast-append-photos');
    const scope = form.querySelector('[name="asset_scope"]');
    const $ = window.jQuery;
    let initialized = false;
    let importing = false;
    const tell = (message, error = false) => {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', error);
    };
    const addListener = (id, name, fn) => document.getElementById(id)?.addEventListener(name, fn);
    const editor = () => $(textarea);
    const code = () => initialized ? editor().summernote('code') : textarea.value;
    const count = () => {
        const text = rich.querySelector('.note-editable')?.innerText ?? textarea.value;
        document.getElementById('bast-rich-words').textContent = text.trim().split(/\s+/).filter(Boolean).length + ' kata';
    };
    function setCode(html) {
        textarea.value = html;
        if (initialized) editor().summernote('code', html);
        count();
    }
    function setMode() {
        const isRich = form.querySelector('[name="template_mode"]:checked')?.value === 'rich';
        rich.hidden = !isRich;
        legacy.hidden = isRich;
        for (const field of legacy.querySelectorAll('input, select, textarea, button')) field.disabled = isRich;
        for (const field of rich.querySelectorAll('input, select, textarea, button')) {
            if (!field.classList.contains('bast-rich-sample')) field.disabled = !isRich;
        }
        if (!isRich || initialized) return;
        if (!$ || !$.fn.summernote) {
            tell('Library editor tidak dapat dimuat. Muat ulang halaman atau gunakan redaksi standar.', true);
            return;
        }
        editor().summernote({
            height: 500,
            minHeight: 350,
            maxHeight: 850,
            dialogsInBody: true,
            disableDragAndDrop: true,
            placeholder: 'Tulis isi berita acara di sini...',
            fontNames: ['Arial','Calibri','Cambria','Times New Roman','Helvetica','Courier New'],
            fontNamesIgnoreCheck: ['Arial','Calibri','Cambria','Times New Roman','Helvetica','Courier New'],
            fontSizes: ['8','9','10','11','12','14','16','18','20','24','28','36'],
            toolbar: [
                ['history', ['undo','redo']],
                ['style', ['style','bold','italic','underline','clear']],
                ['font', ['fontname','fontsize','color']],
                ['para', ['ul','ol','paragraph']],
                ['insert', ['table','hr']],
            ],
            callbacks: {
                onInit: count,
                onChange: (html) => { textarea.value = html; count(); },
                onPaste: (event) => {
                    // Paste plain text only; imported DOCX is sanitized on the server.
                    const e = event.originalEvent || event;
                    const clipboard = e.clipboardData;
                    if (!clipboard) return;
                    event.preventDefault();
                    const text = clipboard.getData('text/plain');
                    editor().summernote('insertText', text);
                },
                onImageUpload: () => tell('Gunakan tombol Gambar untuk menyisipkan JPEG/PNG lokal.', true),
            },
        });
        initialized = true;
        count();
    }
    function insert(html) {
        if (!initialized) { textarea.value += html; count(); return; }
        editor().summernote('restoreRange');
        editor().summernote('focus');
        editor().summernote('pasteHTML', html);
        editor().summernote('saveRange');
        textarea.value = code(); count();
    }
    function token(value) {
        if (!/^\{[a-z_]+\}$/.test(value)) return;
        if (value === '{daftar_aset}') {
            assets.checked = false;
            insert('<p>{daftar_aset}</p><p><br></p>');
            tell('Daftar aset disisipkan. Pastikan placeholder berada pada paragraf tersendiri.');
        } else insert(value + '&nbsp;');
    }
    for (const el of form.querySelectorAll('[name="template_mode"]')) el.addEventListener('change', setMode);
    for (const el of rich.querySelectorAll('[data-bast-token]')) el.addEventListener('click', () => token(el.dataset.bastToken));
    addListener('bast-rich-token','change',e=>{token(e.target.value);e.target.value='';});
    addListener('bast-rich-load','click',()=>{
        const style=document.getElementById('bast-rich-example').value;
        if (!window.confirm('Ganti isi editor dengan contoh yang dipilih? Perubahan belum disimpan akan hilang.')) return;
        const sample=[...rich.querySelectorAll('.bast-rich-sample')].find(el=>el.dataset.key===scope.value+':'+style);
        if (!sample) return;
        setCode(sample.value);
        assets.checked = style === 'appendix' && scope.value === 'multiple';
        if (style === 'appendix') photos.checked = true;
        tell('Contoh dimuat. Sesuaikan redaksi, placeholder dan lampiran sebelum menyimpan.');
    });
    addListener('bast-rich-pasal','click',()=>{
        const text = rich.querySelector('.note-editable')?.innerText ?? '';
        const next = [...text.matchAll(/PASAL\s+(\d+)/gi)].reduce((max,m)=>Math.max(max,Number(m[1])),0)+1;
        insert('<h3 style="text-align:center">PASAL '+next+'<br>JUDUL PASAL</h3><p>Isi ketentuan pasal.</p><p><br></p>');
    });
    addListener('bast-rich-break','click',()=>insert('<div class="asetra-page-break">Batas halaman</div><p><br></p>'));
    addListener('bast-rich-appendix','change',e=>{
        if (e.target.value==='assets') { assets.checked=true; tell('Lampiran daftar aset aktif. Hapus placeholder {daftar_aset} di editor jika masih ada agar tidak ganda.'); }
        else if (e.target.value==='photo') { photos.checked=true; tell('Lampiran foto aset otomatis aktif.'); }
        else if (e.target.value==='notes') token('{catatan_lampiran}');
        e.target.value='';
    });
    addListener('bast-rich-image','change',e=>{
        const f=e.target.files?.[0]; e.target.value='';
        if (!f) return;
        if (!['image/png','image/jpeg'].includes(f.type) || f.size>135000) { tell('Gambar harus JPEG/PNG maksimal 135 KB. Gunakan gambar terkompresi.',true);return; }
        const reader=new FileReader();
        reader.onload=()=>{
            if (!/^data:image\/(png|jpeg);base64,[A-Za-z0-9+/=]+$/.test(reader.result)) return;
            const probe=new Image();
            probe.onload=()=>{
                if (probe.naturalWidth*probe.naturalHeight>3000000) {tell('Resolusi gambar terlalu besar.',true);return;}
                insert('<img src="'+reader.result+'" alt="Gambar dokumen" style="width:30%"><p><br></p>');
            };
            probe.onerror=()=>tell('Gambar tidak dapat dibaca.',true); probe.src=reader.result;
        };
        reader.readAsDataURL(f);
    });
    addListener('bast-rich-word-file','change',async e=>{
        const input=e.target, file=input.files?.[0];input.value='';
        if (!file || importing) return;
        if (!/\.docx$/i.test(file.name) || file.size>2097152) {tell('Pilih Word .docx maksimal 2 MB.',true);return;}
        if (!window.confirm('Muat isi Word ke editor dan ganti isi yang sedang diedit?')) return;
        const payload=new FormData();
        payload.append('_token',form.querySelector('[name="_token"]').value);
        payload.append('preset_word',file);
        importing=true; tell('Mengimpor Word…');
        try {
            const res=await fetch(input.dataset.url,{method:'POST',body:payload,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
            const result=await res.json();
            if (!res.ok) throw new Error(Object.values(result.errors??{}).flat().join(' ')||result.message||'Gagal mengimpor.');
            if (typeof result.html!=='string') throw new Error('Hasil impor tidak valid.');
            setCode(result.html);
            tell('Word dimuat. Periksa format, pasal, placeholder, gambar dan lampiran; belum tersimpan.');
        } catch (e) {tell(e.message || 'Impor Word gagal.',true);}
        finally {importing=false;}
    });
    form.addEventListener('submit', e=>{
        if(importing) {e.preventDefault();tell('Tunggu hingga impor Word selesai.',true);return;}
        if (form.querySelector('[name="template_mode"]:checked')?.value==='rich') textarea.value=code();
    });
    setMode();
})();
