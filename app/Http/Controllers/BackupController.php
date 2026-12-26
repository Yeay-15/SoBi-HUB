<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Models\AuditLog;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    use ResolvesProfile;

    public function __construct(private BackupService $backups) {}

    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $profile = $this->profile($request);

        if (! $this->backups->available()) {
            return back()->withErrors(['backup' => 'Ekstensi PHP zip belum terpasang di container (tambahkan ext-zip ke image).']);
        }

        $backup = $this->backups->build($profile);

        AuditLog::record('backup', null, 'Backup penuh diunduh ('.$backup['filename'].')', $backup['summary'], $profile->id);

        return response()
            ->download($backup['path'], $backup['filename'], ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }
}
