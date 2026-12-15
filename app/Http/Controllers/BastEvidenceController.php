<?php

namespace App\Http\Controllers;

use App\Models\Bast;
use App\Services\Access;
use App\Services\BastDocuments;
use Illuminate\Http\Request;

class BastEvidenceController extends Controller {
    public function store(Request $request, Bast $bast, BastDocuments $service) {
        abort_unless(BastDocuments::canUpload($request->user(), $bast), 403);
        abort_unless(BastDocuments::fullyApproved($bast), 422, 'BAST belum selesai disetujui.');
        $data = $request->validate([
            'signed_pdf' => 'required|file|max:'.BastDocuments::signedMaxKb($bast).'|mimetypes:application/pdf',
            'signature_type' => 'required|in:tte,wet',
            'photo' => 'nullable|file|max:2048|mimetypes:image/jpeg,image/png',
            'confirmed' => 'accepted'
        ]);
        $service->upload(
            $request->user(),
            $bast,
            $request->file('signed_pdf'),
            $request->file('photo'),
            $data['signature_type']
        );
        return redirect()
            ->route('basts.show', $bast)
            ->with('success', 'Arsip dokumen bertanda tangan berhasil disimpan.');
    }

    public function photo(Request $request, Bast $bast, BastDocuments $service) {
        abort_unless(BastDocuments::canUpload($request->user(), $bast), 403);
        abort_unless(BastDocuments::fullyApproved($bast), 422);
        $request->validate(['photo' => 'required|file|max:2048|mimetypes:image/jpeg,image/png']);
        $service->upload($request->user(), $bast, null, $request->file('photo'), null);
        return redirect()->route('basts.show', $bast)->with('success', 'Foto dokumentasi berhasil disimpan.');
    }

    public function preview(Request $request, Bast $bast, int $evidence)
    {
        Access::bast($request->user(), $bast);
        $row = $bast->evidence()->where('kind', 'signed')->findOrFail($evidence);
        abort_unless($row->mime === 'application/pdf', 404);
        $bytes = BastDocuments::verifiedContent($row);
        $name = ($bast->type === 'return' ? 'BAP' : 'BAST').'-'.$bast->id.'-signed.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            'Content-Length' => (string) strlen($bytes),
        ]);
    }

    public function download(Request $request, Bast $bast, int $evidence) {
        Access::bast($request->user(), $bast);
        $row = $bast->evidence()->whereIn('kind', ['signed', 'photo'])->findOrFail($evidence);
        $bytes = BastDocuments::verifiedContent($row);
        $extension = match ($row->mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => abort(500)
        };
        $name = 'BAST-' . $bast->id . '-' . $row->kind . '.' . $extension;
        return response($bytes, 200, [
            'Content-Type' => $row->mime,
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Length' => (string) strlen($bytes)
        ]);
    }
}
