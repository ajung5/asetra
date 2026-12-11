<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\BastEvidence;
use App\Models\BastPreset;
use App\Models\Opd;
use App\Models\User;
use App\Services\Access;
use App\Services\BastDeletion;
use App\Services\BastDocuments;
use App\Services\BastPdf;
use App\Services\BastPresetPreview;
use App\Services\BastReport;
use App\Services\BastUploadedFooter;
use App\Services\BastWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class BastController extends Controller
{
    public function index(Request $r)
    {
        $type = $r->routeIs('basts.returns') ? 'return' : 'handover';
        $filters = BastReport::filters($r);
        $q = BastReport::query($r->user(), $type, $filters);
        $metrics = BastReport::metrics($q, $filters);
        $perPage = in_array($r->integer('per_page'), [10, 25, 50, 100], true) ? $r->integer('per_page') : 10;
        $basts = $q->withExists(['signedDocument', 'draftDocument'])->orderByDesc('id')->paginate($perPage)->withQueryString();
        $canReset = $r->user()->admin() && BastDeletion::resetAllowed() && ! BastEvidence::exists() && ! DB::table('bast_additional_assets')->exists();

        return response()
            ->view('basts.index', compact('basts', 'type', 'filters', 'metrics', 'canReset'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function report(Request $r, string $type)
    {
        $filters = BastReport::filters($r);
        $q = BastReport::query($r->user(), $type, $filters)->withExists('signedDocument');
        // Treat text as data in spreadsheet software, never as formulas.
        $safe = static function ($value): string {
            $text = (string) $value;

            return preg_match('/^(?:[\x00-\x20]*[=+\-@]|[\t\r\n])/u', $text) ? "'".$text : $text;
        };

        return response()->streamDownload(
            function () use ($q, $safe) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv(
                    $file,
                    [
                        'Nomor',
                        'Jenis',
                        'Tanggal kejadian',
                        'ID aset',
                        'Nama aset',
                        'Unit Kerja pemilik',
                        'Unit Kerja pengguna',
                        'Status',
                        'Persetujuan',
                        'Arsip bertanda tangan',
                    ],
                    ';',
                    '"',
                    ''
                );
                foreach ($q->lazyById(200) as $b) {
                    $snapshot = $b->snapshot;
                    $row = [
                        $b->number,
                        $b->type === 'return' ? 'Pengembalian' : 'Serah Terima',
                        $b->occurred_at->toDateString(),
                        implode(' | ', array_column($b->assetsSnapshot(), 'inventory_id')),
                        implode(' | ', array_column($b->assetsSnapshot(), 'name')),
                        $snapshot['opd']['name'] ?? '',
                        $snapshot['holder_opd']['name'] ?? ($snapshot['opd']['name'] ?? ''),
                        BastReport::STATUS[$b->status] ?? $b->status,
                        $b->approvalCount().'/'.count($b->signerSlots()),
                        $b->signed_document_exists
                            ? 'Sudah diunggah'
                            : ($b->status === 'completed'
                                ? 'Belum diunggah'
                                : 'Belum selesai'),
                    ];
                    fputcsv($file, array_map($safe, $row), ';', '"', '');
                }
                fclose($file);
            },
            'laporan-'.($type === 'return' ? 'pengembalian' : 'serah-terima').'.csv',
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function choose(Request $r)
    {
        $type = $r->query('type') === 'return' ? 'return' : 'handover';
        $search = $r->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $assets = Access::preparationAssets($r->user())
            ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('inventory_id', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')->orWhere('serial', 'like', '%'.$search.'%')))
            ->when($type === 'return', fn ($q) => $q->whereNotNull('holder_id'), fn ($q) => $q->whereNull('holder_id'))
            ->with('opd')->orderBy('inventory_id')->paginate(25)->withQueryString();

        return view('basts.choose', compact('assets', 'type', 'search'));
    }

    public function create(Request $r, Asset $asset)
    {
        Access::prepareBast($r->user(), $asset);
        abort_unless($asset->isOperational(), 422, 'Aset nonaktif tidak dapat dibuatkan BAST.');

        $ownerPeople = User::assignedTo((int) $asset->opd_id)->where('active', true)->orderBy('name')->get();
        $opds = Opd::orderBy('name')->get()->keyBy('id');
        $recipients = [];
        $users = User::where('active', true)->with('additionalAssignments')->orderBy('name')->get();
        $currentOpdId = $asset->holderOpdId();
        $selfOnly = ! Access::canPrepareForOthers($r->user(), $asset);
        foreach ($users as $person) {
            if (($selfOnly && $person->id !== $r->user()->id) ||
                ($asset->holder_id && $person->id !== $asset->holder_id)) {
                continue;
            }
            $assignments = $person->additionalAssignments
                ->map(fn ($a) => ['opd_id' => $a->opd_id, 'position' => $a->position, 'functions' => $a->functions])
                ->all();
            $assignments[] = [
                'opd_id' => $person->opd_id,
                'position' => $person->position,
                'functions' => $person->functions,
            ];
            foreach ($assignments as $assignment) {
                $id = (int) $assignment['opd_id'];
                if (
                    ! isset($opds[$id]) ||
                    ! in_array('holder', $assignment['functions'] ?? [], true) ||
                    ! filled($assignment['position']) ||
                    ($selfOnly && ! $currentOpdId && $id !== (int) $asset->opd_id) ||
                    ($currentOpdId && $id !== $currentOpdId)
                ) {
                    continue;
                }
                $recipients[$id][] = [
                    'id' => $person->id,
                    'name' => $person->name,
                    'position' => $assignment['position'],
                ];
            }
        }

        return view('basts.form', [
            'asset' => $asset,
            'people' => $ownerPeople,
            'opds' => $opds,
            'recipients' => $recipients,
            'currentOpdId' => $currentOpdId,
            'dateBounds' => BastWorkflow::dateBounds($asset),
            'presets' => BastPreset::where('type', $asset->holder_id ? 'return' : 'handover')
                ->where('active', true)->whereNull('default_key')->orderBy('name')->orderBy('id')->get(['id', 'name', 'revision', 'asset_scope']),
            'additionalAssets' => Access::preparationAssets($r->user())
                ->where('opd_id', $asset->opd_id)->where('holder_id', $asset->holder_id)
                ->where('id', '!=', $asset->id)->orderBy('inventory_id')->get()
                ->filter(fn ($item) => Access::canPrepareBast($r->user(), $item)
                    && $item->holderOpdId() === $currentOpdId),
        ]);
    }

    public function store(Request $r, BastWorkflow $service)
    {
        $d = $r->validate([
            'number' => 'required|string|max:100|unique:basts',
            'type' => 'required|in:handover,return',
            'occurred_at' => 'required|date_format:Y-m-d|before_or_equal:today',
            'asset_id' => 'required|integer|exists:assets,id',
            'asset_ids' => 'sometimes|array|max:99',
            'asset_ids.*' => 'required|integer|distinct|different:asset_id|exists:assets,id',
            'user_id' => 'required|exists:users,id',
            'responsible_id' => 'required|exists:users,id',
            'holder_opd_id' => 'nullable|integer|exists:opds,id',
            'appendix_notes' => 'nullable|string|max:1000',
            'draft_source' => 'nullable|in:system,upload',
            'preset_id' => 'nullable|integer|min:1|prohibited_if:draft_source,upload',
            'draft_pdf' => [
                'bail', 'required_if:draft_source,upload', 'prohibited_unless:draft_source,upload',
                'nullable', 'file', 'extensions:pdf,docx', 'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip', 'max:'.BastDocuments::MAX_KB,
            ],
        ], [
            'appendix_notes.max' => 'Catatan lampiran maksimal 1.000 karakter.',
            'draft_pdf.required_if' => 'Pilih PDF atau Word (.docx) draf Berita Acara.',
            'draft_pdf.prohibited_unless' => 'Pilih sumber Unggah draf sendiri untuk mengirim dokumen.',
            'draft_pdf.extensions' => 'Draf Berita Acara harus berupa file .pdf atau .docx.',
            'draft_pdf.mimetypes' => 'Draf Berita Acara harus berupa PDF atau Word yang valid.',
            'draft_pdf.max' => 'Ukuran draf Berita Acara maksimal 2 MB.',
        ]);
        $draft = $d['draft_pdf'] ?? null;
        unset($d['draft_source'], $d['draft_pdf']);
        $b = $service->create($r->user(), $d, $draft);

        return redirect()->route('basts.show', $b);
    }

    public function show(Request $r, Bast $bast)
    {
        Access::bast($r->user(), $bast);

        $documents = $bast
            ->evidence()
            ->select(['id', 'bast_id', 'kind', 'signature_type', 'uploaded_by', 'mime', 'size', 'sha256', 'created_at'])
            ->with('uploader:id,name')
            ->orderBy('id')
            ->get();
        $draft = $documents->firstWhere('kind', 'draft');
        $documents = $documents->whereIn('kind', ['signed', 'photo']);
        $reviewPresets = (! $draft && Access::canApproveBast($r->user(), $bast))
            ? BastPreset::where('type', $bast->type)->where('asset_scope', BastPreset::scopeForCount(count($bast->assetsSnapshot())))->where('active', true)->whereNull('default_key')->orderBy('name')->get(['id', 'name', 'revision'])
            : collect();

        return response()
            ->view('basts.show', compact('bast', 'documents', 'draft', 'reviewPresets'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function presetSample(Request $r, Asset $asset): Response
    {
        Access::prepareBast($r->user(), $asset);
        $data = $r->validate(['asset_scope' => 'required|in:single,multiple', 'preset_id' => 'nullable|integer|min:1']);
        $type = $asset->holder_id ? 'return' : 'handover';
        $preset = isset($data['preset_id'])
            ? BastPreset::where('type', $type)->where('asset_scope', $data['asset_scope'])->where('active', true)->findOrFail($data['preset_id'])
            : BastPreset::standard($type, $data['asset_scope']);

        return BastPresetPreview::response($type, $data['asset_scope'], $preset && ! $preset->usesOriginalLayout() ? $preset : null);
    }

    public function updatePreset(Request $r, Bast $bast, BastWorkflow $service)
    {
        $data = $r->validate(['preset_id' => 'present|nullable|integer|min:1']);
        $service->updatePreset($r->user(), $bast, isset($data['preset_id']) ? (int) $data['preset_id'] : null);

        return back()->with('success', 'Draft diperbarui. Periksa kembali preview sebelum menyetujui.');
    }

    public function approve(Request $r, Bast $bast, BastWorkflow $service)
    {
        $r->validate(['confirmation' => 'accepted']);
        $service->approve($r->user(), $bast);

        return back()->with(
            'success',
            'Persetujuan tercatat. Pengguna aset berubah setelah seluruh pihak yang diwajibkan menyetujui.'
        );
    }

    public function cancel(Request $r, Bast $bast, BastWorkflow $service)
    {
        $d = $r->validate(['reason' => 'required|string|min:5|max:1000']);
        $service->cancel($r->user(), $bast, $d['reason']);

        return back();
    }

    public function preview(Request $r, Bast $bast)
    {
        Access::bast($r->user(), $bast);

        $hasUploadedDraft = $bast->draftDocument()->exists();

        return response()->view('basts.preview', compact('bast', 'hasUploadedDraft'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $r, Bast $bast)
    {
        Access::bast($r->user(), $bast);

        $draft = $bast->draftDocument()->first();
        if ($draft !== null) {
            $content = BastDocuments::verifiedContent($draft);
            // Always retain the byte-exact original PDF in the archive.
            // Stamp only the derived preview/download, never signed evidence.
            $original = $r->boolean('original');
            if (! $original) {
                $content = BastUploadedFooter::render($bast, $content);
            }
            $disposition = $r->boolean('download') ? 'attachment' : 'inline';
            $filename = 'BAST-'.$bast->id.($original ? '-asli.pdf' : '-draf.pdf');

            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
                'Content-Length' => (string) strlen($content),
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            ]);
        }

        $pdf = BastPdf::make($bast);
        $filename = 'BAST-'.$bast->id.'.pdf';
        $response = $r->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }
}
