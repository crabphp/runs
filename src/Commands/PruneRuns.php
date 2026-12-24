<?php

declare(strict_types=1);

namespace Crab\Runs\Commands;

use Crab\Contracts\Console\Command;
use Crab\Contracts\Console\Input;
use Crab\Contracts\Console\Output;
use Crab\Contracts\Runs\Runs;
use Psr\Clock\ClockInterface;

final readonly class PruneRuns implements Command
{
    public function __construct(
        private Runs $runs,
        private ?ClockInterface $clock = null,
    ) {}

    public function description(): string
    {
        return <<<'TEXT'
            Delete completed runs, and their steps, that ended some days ago
            Options:
              --days=30   Keep those that ended within so many days, from 1 to 9999
              --failed    Delete failed runs as old too; they can then not be retried

            Runs are kept until this deletes them. Schedule it every day.
            TEXT;
    }

    public function handle(Input $input, Output $output): int
    {
        $days = $input->value('days', '30') ?? '30';
        if ($input->arguments() !== [] || preg_match('/^[1-9][0-9]{0,3}$/D', $days) !== 1) {
            $output->error('--days takes a whole number from 1 to 9999; use runs:prune --days=30.');
            return 1;
        }
        $now = $this->clock?->now() ?? new \DateTimeImmutable();
        $pruned = $this->runs->prune($now->modify("-{$days} days"), $input->flag('failed'));
        $output->line($pruned === 1 ? 'Deleted 1 run.' : "Deleted {$pruned} runs.");
        return 0;
    }
}
