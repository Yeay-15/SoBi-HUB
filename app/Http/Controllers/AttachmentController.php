<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\AttachmentMetaRequest;
use App\Models\Attachment;
use App\Models\Transaction;
use App\Services\AttachmentService;
use App\Services\ThumbnailService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Satu-satunya pintu menuju file privat. Route berada di balik middleware "auth".
 */
class AttachmentController extends Controller
{
    use ResolvesProfile;

    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        $this->authorizeOwner($request, $attachment);

        return Storage::disk(AttachmentService::DISK)->response(
            $attachment->file_path,
            $attachment->original_name,
            $this->headers($attachment),
            'inline'
        );
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $this->authorizeOwner($request, $attachment);

        return Storage::disk(AttachmentService::DISK)->download(
            $attachment->file_path, $attachment->original_name, $this->headers($attachment)
        );
    }

    /**
     * Thumbnail kecil untuk grid Arsip. Dibuat saat diminta (tidak disimpan di disk); ETag + cache privat
     * membuat browser tidak meminta ulang. Bila tak bisa dibuat (bukan gambar, tanpa GD, gagal decode)
     * diarahkan ke file asli supaya grid tetap berfungsi.
     */
    public function thumb(Request $request, Attachment $attachment, ThumbnailService $thumbs): Response|RedirectResponse
    {
        $this->authorizeOwner($request, $attachment);

        $response = response('', 200);
        $response->setEtag(md5($attachment->id.'|'.$attachment->file_path.'|'.$attachment->size_bytes.'|'.ThumbnailService::MAX_EDGE));
        $response->setPrivate()->setMaxAge(86400);

        if ($response->isNotModified($request)) {
            return $response;
        }

        $thumb = $thumbs->make($attachment);

        if ($thumb === null) {
            return redirect()->route('attachments.show', $attachment);
        }

        $response->setContent($thumb['contents']);
        $response->headers->set('Content-Type', $thumb['mime']);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /** Ubah caption & flag atribut Sobat Bumi. */
    public function update(AttachmentMetaRequest $request, Attachment $attachment): RedirectResponse
    {
        $this->authorizeOwner($request, $attachment);

        $attachment->update([
            'caption' => $request->input('caption') ?: null,
            'has_sobi_attribute' => $request->boolean('has_sobi_attribute'),
        ]);

        return back()->with('status', 'Keterangan lampiran disimpan.');
    }

    public function destroy(
        Request $request, Attachment $attachment, AttachmentService $files, TransactionService $transactions
    ): RedirectResponse {
        $this->authorizeOwner($request, $attachment);

        $owner = $attachment->attachable;

        DB::transaction(function () use ($attachment, $files, $owner, $transactions) {
            $files->delete($attachment);

            if ($owner instanceof Transaction) {
                $transactions->syncReceiptStatus($owner->refresh());
            }
        });

        return back()->with('status', 'Lampiran dihapus.');
    }

    private function headers(Attachment $attachment): array
    {
        return [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];
    }
}
