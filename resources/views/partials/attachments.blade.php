{{-- $attachments, $deletable (bool), $meta (bool: caption + atribut Sobat Bumi dapat diedit). Letakkan DI LUAR <form> lain. --}}
@if ($attachments->isNotEmpty())
<ul class="space-y-2">
    @foreach ($attachments as $a)
        <li class="rounded-lg border border-slate-200 bg-white p-2 text-sm">
            <div class="flex items-center justify-between gap-2">
                <button type="button" class="flex min-w-0 items-center gap-2 text-left hover:underline"
                        @click="$dispatch('open-preview', { url: '{{ route('attachments.show', $a) }}', mime: '{{ $a->mime_type }}', name: @js($a->original_name) })">
                    <x-icon :name="$a->isPdf() ? 'file' : 'image'" class="h-4 w-4 shrink-0 text-slate-500"/>
                    <span class="truncate">{{ $a->original_name }}</span>
                    <span class="shrink-0 rounded bg-slate-100 px-1.5 text-xs text-slate-500">{{ $a->doc_slot->label() }}</span>
                    <span class="shrink-0 text-xs text-slate-400">{{ $a->humanSize() }}</span>
                </button>
                <span class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('attachments.download', $a) }}" class="btn-ghost btn-sm"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg> Unduh</a>
                    @if ($deletable ?? false)
                        <form method="POST" action="{{ route('attachments.destroy', $a) }}" onsubmit="return confirm('Hapus lampiran ini?')">
                            @csrf @method('DELETE')
                            <button class="btn-danger btn-sm"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/><path d="M10 11v5M14 11v5"/></svg> Hapus</button>
                        </form>
                    @endif
                </span>
            </div>
            @if ($meta ?? false)
                <form method="POST" action="{{ route('attachments.update', $a) }}" class="mt-2 flex flex-wrap items-center gap-2">
                    @csrf @method('PATCH')
                    <input type="text" name="caption" value="{{ $a->caption }}" placeholder="Caption untuk laporan" maxlength="255" class="min-w-0 flex-1 rounded-lg border-slate-300 py-1 text-sm">
                    <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="has_sobi_attribute" value="1" @checked($a->has_sobi_attribute)> Atribut Sobat Bumi</label>
                    <button class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-medium text-white">Simpan</button>
                </form>
            @elseif ($a->caption)
                <p class="mt-1 text-xs text-slate-500">{{ $a->caption }}</p>
            @endif
        </li>
    @endforeach
</ul>
@endif
