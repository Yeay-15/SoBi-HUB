<?php

namespace App\Http\Controllers;

use App\Enums\ArchiveFolder;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Services\ArchiveService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    use ResolvesProfile;

    /** File per halaman pada level "files" (Daftar maupun Thumbnail). */
    public const PER_PAGE = 24;

    public function index(Request $request, ArchiveService $archive): View
    {
        $f = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'folder' => ['nullable', Rule::enum(ArchiveFolder::class)],
            'view' => ['nullable', 'in:list,grid'],
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);
        $term = trim((string) ($f['q'] ?? ''));

        $items = $archive->items($this->profile($request));

        $year = $f['year'] ?? null;
        $month = $year ? ($f['month'] ?? null) : null;
        $folder = $month ? ArchiveFolder::tryFrom($f['folder'] ?? '') : null;

        if ($term !== '') {
            [$year, $month, $folder] = [null, null, null];
        }

        $level = match (true) {
            $term !== '' => 'search',
            $folder !== null => 'files',
            $month !== null => 'folders',
            $year !== null => 'months',
            default => 'years',
        };

        $scoped = $items
            ->when($year, fn ($c) => $c->where('year', $year))
            ->when($month, fn ($c) => $c->where('month', $month));

        $all = match ($level) {
            // Pencarian bersifat global (semua tahun/bulan/folder); tahun/bulan/folder di URL diabaikan.
            'search' => $items->filter(fn (array $i) => $this->matches($i, $term))->sortByDesc('date')->values(),
            'files' => $scoped->where('folder', $folder)->sortByDesc('date')->values(),
            default => collect(),
        };
        $page = min((int) ($f['page'] ?? 1), max(1, (int) ceil($all->count() / self::PER_PAGE)));
        $files = (new LengthAwarePaginator(
            $all->forPage($page, self::PER_PAGE)->values(), $all->count(), self::PER_PAGE, $page, ['path' => route('archive.index')]
        ))->appends($request->query());

        return view('archive.index', [
            'level' => $level,
            'year' => $year,
            'month' => $month,
            'folder' => $folder,
            'view' => $f['view'] ?? 'list',
            'term' => $term,
            'years' => $items->groupBy('year')->map->count()->sortKeysDesc(),
            'months' => $scoped->groupBy('month')->map->count()->sortKeysDesc(),
            'folders' => collect(ArchiveFolder::cases())->mapWithKeys(
                fn ($c) => [$c->value => $scoped->where('folder', $c)->count()]
            ),
            'files' => $files,
            'totalFiles' => $items->count(),
            'totalBytes' => $items->sum(fn ($i) => $i['attachment']->size_bytes),
        ]);
    }

    /** Cocokkan (tanpa membedakan huruf besar/kecil) nama file, keterangan, sumber data, dan jenis dokumen. */
    private function matches(array $item, string $term): bool
    {
        $a = $item['attachment'];

        foreach ([$a->original_name, $a->caption, $item['source'], $a->doc_slot->label()] as $field) {
            if ($field !== null && mb_stripos((string) $field, $term) !== false) {
                return true;
            }
        }

        return false;
    }
}
