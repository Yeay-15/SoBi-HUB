@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
    @use('App\Models\AuditLog')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-bold">Log Aktivitas</h1>
        <a href="{{ route('settings.edit') }}" class="text-sm text-slate-500 hover:underline">← Pengaturan</a>
    </div>

    <form method="GET" action="{{ route('audit.index') }}"
        class="mb-4 flex flex-wrap items-end gap-2 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-100">
        <label class="text-sm font-medium">Data
            <select name="subject" class="mt-1 block rounded-lg border-slate-300 text-sm">
                <option value="">Semua</option>
                @foreach (AuditLog::SUBJECTS as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['subject'] ?? null) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium">Kejadian
            <select name="event" class="mt-1 block rounded-lg border-slate-300 text-sm">
                <option value="">Semua</option>
                @foreach (AuditLog::EVENTS as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['event'] ?? null) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button
            class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Terapkan</button>
        @if ($filters)
            <a href="{{ route('audit.index') }}" class="py-2 text-sm text-slate-500 hover:underline">Reset</a>
        @endif
    </form>

    @if ($logs->isEmpty())
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-100">Belum ada
            aktivitas tercatat.</p>
    @else
        <ul class="divide-y rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
            @foreach ($logs as $log)
                @php
                    $badge = match ($log->event) {
                        'created' => 'bg-emerald-100 text-brand-700',
                        'updated' => 'bg-sky-100 text-sky-700',
                        'deleted' => 'bg-rose-100 text-rose-700',
                        default => 'bg-slate-100 text-slate-700',
                    };
                @endphp
                <li class="px-4 py-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $badge }}">{{ $log->eventName() }}</span>
                        @if ($log->subject_type)
                            <span class="font-medium">{{ $log->subjectName() }}</span>
                        @endif
                        <span class="text-slate-600">{{ $log->subject_label }}</span>
                        <span
                            class="ml-auto text-xs text-slate-400">{{ $log->created_at->timezone(config('app.timezone'))->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                    </div>
                    @if ($log->details)
                        <ul class="mt-1.5 space-y-0.5 pl-1 text-xs text-slate-500">
                            @foreach ($log->details as $key => $value)
                                @if (is_array($value) && array_key_exists('old', $value))
                                    <li><span class="font-medium text-slate-600">{{ AuditLog::fieldLabel($key) }}:</span>
                                        <span class="line-through">{{ $value['old'] ?? '-' }}</span> →
                                        {{ $value['new'] ?? '-' }}
                                    </li>
                                @else
                                    <li><span class="font-medium text-slate-600">{{ $key }}:</span>
                                        {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</li>
                                @endif
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
