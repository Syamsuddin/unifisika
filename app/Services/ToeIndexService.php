<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Relation;
use App\Models\Theory;
use Illuminate\Database\Eloquent\Builder;

/**
 * Indeks ToE (docs/06 P5). Slice admin F-05 baru memakai indikator kelengkapan kurasi untuk dasbor
 * (docs/15); rumus I(S) beserta profil dibangun di F-22.
 */
class ToeIndexService
{
    /**
     * Empat indikator kelengkapan kurasi (docs/06 P5). `criteria` belum tercatat sebelum F-13
     * dibangun, jadi "syarat tercatat" bernilai null (tampil "belum tersedia").
     *
     * @return array{branch_coverage: ?float, connectedness: ?float, verification: ?float, criteria_recorded: ?float}
     */
    public function completeness(): array
    {
        $weighted = Branch::where('weight', '>', 0)->pluck('id');
        $established = $this->establishedTheories()->get(['id', 'branch_id', 'is_framework_root']);

        $absorbed = Relation::where('type', 'limit_of')
            ->whereIn('to_theory_id', $established->pluck('id'))
            ->whereHas('from')
            ->distinct()->pluck('to_theory_id')->flip();
        $connected = $established->filter(fn (Theory $t) => $t->is_framework_root || isset($absorbed[$t->id]))->count();

        // Klaim ber-locale NULL (kolom tak-terjemah dan seluruh baris) berlaku juga untuk locale id.
        $claims = Claim::where(fn ($q) => $q->where('locale', 'id')->orWhereNull('locale'));
        $total = (clone $claims)->count();

        return [
            'branch_coverage' => $this->ratio($established->pluck('branch_id')->unique()->count(), $weighted->count()),
            'connectedness' => $this->ratio($connected, $established->count()),
            'verification' => $this->ratio($claims->where('review_status', 'verified')->count(), $total),
            'criteria_recorded' => null,
        ];
    }

    /** T: teori `established` berkategori bukan `math` di rumpun berbobot > 0 (docs/06 P5). */
    private function establishedTheories(): Builder
    {
        return Theory::query()
            ->where('evidence_status', 'established')
            ->where('category', '!=', 'math')
            ->whereHas('branch', fn ($q) => $q->where('weight', '>', 0));
    }

    private function ratio(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole, 4);
    }
}
