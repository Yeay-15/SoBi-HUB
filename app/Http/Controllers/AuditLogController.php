<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    use ResolvesProfile;

    public function index(Request $request): View
    {
        $profile = $this->profile($request);

        $filters = $request->validate([
            'subject' => ['nullable', Rule::in(array_keys(AuditLog::SUBJECTS))],
            'event' => ['nullable', Rule::in(array_keys(AuditLog::EVENTS))],
        ]);

        $logs = AuditLog::query()
            ->where('profile_id', $profile->id)
            ->when($filters['subject'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($filters['event'] ?? null, fn ($q, $v) => $q->where('event', $v))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', ['logs' => $logs, 'filters' => $filters]);
    }
}
