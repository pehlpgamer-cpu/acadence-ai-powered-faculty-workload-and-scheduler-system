<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CurriculumBackfill;
use Illuminate\Console\Command;

final class ReconcileCurriculumCommand extends Command
{
    protected $signature = 'curriculum:reconcile {--apply : Write the initial curriculum and tag existing exceptions}';

    protected $description = 'Audit curriculum links and optionally backfill verified program placements';

    public function handle(CurriculumBackfill $backfill): int
    {
        if ($this->option('apply')) {
            $backfill->apply();
        }

        $audit = $backfill->audit();
        foreach ($audit as $group => $ids) {
            $this->line($group.': '.count($ids));
            foreach ($ids as $id) {
                $this->line('  '.$id);
            }
        }

        return collect($audit)->every(fn (array $ids) => $ids === []) ? self::SUCCESS : self::FAILURE;
    }
}
