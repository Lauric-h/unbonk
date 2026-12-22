<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\GetMyRaces\ReadModel;

use App\Application\Shared\Pagination;

final readonly class MyRacesListReadModel
{
    /** @param RunnerRaceSummaryReadModel[] $races */
    public function __construct(
        public array $races,
        public int $upcomingCount,
        public int $pastCount,
        public int $totalCount,
        public Pagination $pagination,
        public ?RunnerRaceSummaryReadModel $nextRace = null,
    ) {
    }
}
