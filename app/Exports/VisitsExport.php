<?php

namespace App\Exports;

use App\Models\User;
use App\Support\WebAppScope;
use Generator;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Written row by row: building the whole sheet in memory (Laravel Excel) ran
 * out of memory on large histories.
 */
class VisitsExport
{
    private const CHUNK = 1000;

    /**
     * $search/$filter mirror the VisitsPage filters (month / critical /
     * follow-up) so "export" hands back exactly what the user sees.
     */
    public function __construct(
        private User $user,
        private string $search = '',
        private string $filter = 'all',
    ) {}

    public function query()
    {
        $query = WebAppScope::visits($this->user)
            ->with('beneficiary:id,full_name')
            ->orderBy('visit_date', 'desc');

        if (trim($this->search) !== '') {
            $term = '%' . str_replace('%', '\%', trim($this->search)) . '%';
            $query->where(fn ($q) => $q
                ->where('feedback', 'like', $term)
                ->orWhere('type', 'like', $term)
                ->orWhereHas('beneficiary', fn ($b) => $b->where('full_name', 'like', $term)));
        }

        return match ($this->filter) {
            'month'     => $query->whereMonth('visit_date', now()->month)->whereYear('visit_date', now()->year),
            'critical'  => $query->where('is_critical', true)->whereNull('critical_resolved_at'),
            'follow-up' => $query->where(fn ($q) => $q->where('needs_family_leader', true)->orWhere('needs_service_leader', true)),
            default     => $query,
        };
    }

    public function headings(): array
    {
        return [
            __('visits.beneficiary'),
            __('visits.visit_date'),
            __('visits.type'),
            __('visits.beneficiary_status'),
            __('visits.feedback'),
        ];
    }

    public function map($visit): array
    {
        return [
            $visit->beneficiary?->full_name,
            $visit->visit_date?->toDateString(),
            __('visits.' . $visit->type),
            __('visits.' . $visit->beneficiary_status),
            $visit->feedback,
        ];
    }

    public function writeTo(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow($this->row($this->headings()));

        foreach ($this->visits() as $visit) {
            $writer->addRow($this->row($this->map($visit)));
        }

        $writer->close();
    }

    /** Newest first, in keyset pages so late pages cost the same as early ones. */
    private function visits(): Generator
    {
        $base = $this->query()->reorder()->orderByDesc('visit_date')->orderByDesc('id');
        $last = null;

        do {
            $query = clone $base;

            if ($last) {
                $date = $last->getRawOriginal('visit_date');
                $query->where(fn ($q) => $q
                    ->where('visit_date', '<', $date)
                    ->orWhere(fn ($same) => $same->where('visit_date', $date)->where('id', '<', $last->id)));
            }

            $page = $query->limit(self::CHUNK)->get();
            yield from $page;
            $last = $page->last();
        } while ($page->count() === self::CHUNK);
    }

    /** Explicit string cells: openspout turns a leading "=" into a formula. */
    private function row(array $values): Row
    {
        return new Row(array_map(fn ($value) => new StringCell((string) $value, null), $values));
    }
}
