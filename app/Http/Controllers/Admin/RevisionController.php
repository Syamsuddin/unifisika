<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Revision;
use App\Models\Theory;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/** Riwayat perubahan dan kembalikan revisi (F-21; docs/08 /admin/riwayat). Tulis lewat ReviewService. */
class RevisionController extends Controller
{
    /** Jenis subjek yang bisa disaring: seluruh morph entitas graf (AppServiceProvider). */
    public const TYPES = ['theory', 'person', 'variable', 'experiment', 'relation', 'open_problem'];

    public function index(Request $request): Response
    {
        $type = $request->string('jenis')->value();
        $term = addcslashes($request->string('cari')->trim()->value(), '%_\\');

        $page = Revision::with('user:id,name')
            ->when(in_array($type, self::TYPES, true), fn ($q) => $q->where('subject_type', $type))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('after->slug', 'like', "%{$term}%")->orWhere('before->slug', 'like', "%{$term}%")))
            ->latest('id')->paginate(25)->withQueryString();

        // Relasi tidak punya nama: label dari nama kedua teorinya, termasuk teori yang sudah dihapus lunak.
        $theoryIds = $page->getCollection()->where('subject_type', 'relation')
            ->flatMap(fn (Revision $r) => [($r->after ?? $r->before)['from_theory_id'] ?? null, ($r->after ?? $r->before)['to_theory_id'] ?? null])
            ->filter()->unique()->all();
        $theories = Theory::withTrashed()->whereKey($theoryIds)->get()->mapWithKeys(fn (Theory $t) => [$t->id => $t->t('name')]);

        $revisions = $page->through(fn (Revision $r) => [
            'id' => $r->id,
            'created_at' => $r->created_at?->toIso8601String(),
            'user' => $r->user?->name,
            'subject_type' => $r->subject_type,
            'subject_id' => $r->subject_id,
            'label' => $this->label($r, $theories->all()),
            'action' => match (true) {
                $r->before === null => 'create',
                $r->after === null => 'delete',
                default => 'update',
            },
            'changed' => $r->before !== null && $r->after !== null ? $this->changed($r->before, $r->after) : [],
            'revertible' => in_array($r->subject_type, ReviewService::REVERTIBLE, true),
        ]);

        return Inertia::render('Admin/Revisions', [
            'revisions' => $revisions,
            'types' => self::TYPES,
            'filters' => ['cari' => $request->string('cari')->value(), 'jenis' => $type ?: null],
        ]);
    }

    public function revert(Request $request, Revision $revision, ReviewService $review): RedirectResponse
    {
        $review->revert($revision, $request->user());

        return back()->with('success', __('admin.revision_reverted'));
    }

    /** @param  array<int, string>  $theories */
    private function label(Revision $revision, array $theories): string
    {
        $snapshot = $revision->after ?? $revision->before;
        if ($revision->subject_type === 'relation') {
            return ($theories[$snapshot['from_theory_id'] ?? 0] ?? '—').' → '.($theories[$snapshot['to_theory_id'] ?? 0] ?? '—');
        }
        $name = $snapshot['name'] ?? $snapshot['slug'] ?? null;
        if (is_array($name)) {
            $locale = App::getLocale();
            $name = filled($name[$locale] ?? null) ? $name[$locale] : ($name['id'] ?? null);
        }

        return filled($name) ? (string) $name : '#'.$revision->subject_id;
    }

    /**
     * Nama kolom yang berbeda antara sebelum dan sesudah (tanpa id dan cap waktu dari snapshot impor awal).
     *
     * @return list<string>
     */
    private function changed(array $before, array $after): array
    {
        $keys = array_diff(array_unique([...array_keys($before), ...array_keys($after)]), ['id', 'created_at', 'updated_at', 'deleted_at']);

        return array_values(array_filter($keys, fn ($key) => ($before[$key] ?? null) != ($after[$key] ?? null)));
    }
}
