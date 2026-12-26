<?php

namespace App\Http\Controllers;

use App\Exceptions\BackupRestoreException;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Models\Profile;
use App\Services\AttachmentService;
use App\Services\BackupRestoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Pulihkan dari backup, dua langkah: unggah ZIP → pratinjau (validasi penuh, tanpa mengubah data)
 * → konfirmasi dengan mengetik "PULIHKAN". ZIP disimpan sementara di disk privat per profil + token acak.
 */
class BackupRestoreController extends Controller
{
    use ResolvesProfile;

    public const CONFIRM_WORD = 'PULIHKAN';

    public function __construct(private BackupRestoreService $restores) {}

    public function preview(Request $request): View|RedirectResponse
    {
        $profile = $this->profile($request);
        $maxKb = (int) config('sobihub.restore.max_mb', 200) * 1024;

        $request->validate(
            ['backup' => ['required', 'file', 'mimes:zip', 'max:'.$maxKb]],
            [
                'backup.required' => 'Pilih file backup (.zip) terlebih dahulu.',
                'backup.mimes' => 'File harus berupa ZIP hasil "Unduh backup".',
                'backup.max' => 'Ukuran backup maksimal '.(int) config('sobihub.restore.max_mb', 200).' MB.',
                'backup.uploaded' => 'File gagal diunggah (cek batas upload_max_filesize/post_max_size PHP).',
            ]
        );

        $this->purgeStale($profile);

        $token = Str::random(40);
        $file = $request->file('backup');
        $relative = $file->storeAs($this->dir($profile), $token.'.zip', AttachmentService::DISK);
        $name = Str::limit($file->getClientOriginalName(), 120, '');

        try {
            $result = $this->restores->inspect($this->absolute($relative), $profile);
        } catch (BackupRestoreException $e) {
            Storage::disk(AttachmentService::DISK)->delete($relative);

            return redirect()->route('settings.edit')->withErrors(['restore' => $e->getMessage()]);
        } catch (Throwable $e) {
            Storage::disk(AttachmentService::DISK)->delete($relative);
            report($e);

            return redirect()->route('settings.edit')->withErrors(['restore' => 'Backup tidak dapat dibaca. Pastikan file utuh dan dibuat oleh SoBiHub.']);
        }

        return view('settings.restore-preview', [
            'summary' => $result['summary'],
            'token' => $token,
            'filename' => $name,
            'confirmWord' => self::CONFIRM_WORD,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $input = $request->validate(
            ['token' => ['required', 'string', 'alpha_num', 'size:40'], 'confirm' => ['required', 'in:'.self::CONFIRM_WORD]],
            ['confirm.in' => 'Ketik "'.self::CONFIRM_WORD.'" persis (huruf besar) untuk memastikan.', 'confirm.required' => 'Ketik "'.self::CONFIRM_WORD.'" untuk memastikan.']
        );

        $relative = $this->dir($profile).'/'.$input['token'].'.zip';
        $disk = Storage::disk(AttachmentService::DISK);

        if (! $disk->exists($relative)) {
            return redirect()->route('settings.edit')
                ->withErrors(['restore' => 'Pratinjau sudah kedaluwarsa atau sudah dipakai. Unggah ulang file backup.']);
        }

        try {
            $summary = $this->restores->restore($this->absolute($relative), $profile, (string) $request->input('filename', ''));
        } catch (BackupRestoreException $e) {
            return redirect()->route('settings.edit')->withErrors(['restore' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('settings.edit')->withErrors(['restore' => 'Pemulihan gagal dan dibatalkan; data Anda tidak diubah. Detail ada di log aplikasi.']);
        } finally {
            $disk->delete($relative);
        }

        $total = array_sum($summary['backup']);

        return redirect()->route('dashboard')->with('status', "Pemulihan selesai: {$total} baris dan {$summary['files']} file dipulihkan.".(
            $summary['files_missing'] > 0 ? " {$summary['files_missing']} lampiran tidak punya file di backup (sudah begitu saat backup dibuat)." : ''
        ));
    }

    private function dir(Profile $profile): string
    {
        return 'restore-tmp/'.$profile->id;
    }

    private function absolute(string $relative): string
    {
        return Storage::disk(AttachmentService::DISK)->path($relative);
    }

    /** Buang ZIP sementara yang tidak diselesaikan (> 1 jam). */
    private function purgeStale(Profile $profile): void
    {
        $disk = Storage::disk(AttachmentService::DISK);
        $limit = now()->subMinutes((int) config('sobihub.restore.ttl_minutes', 60))->getTimestamp();

        foreach ($disk->files($this->dir($profile)) as $file) {
            if ($disk->lastModified($file) < $limit) {
                $disk->delete($file);
            }
        }
    }
}
