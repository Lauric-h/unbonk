<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\GetMyNutritionPlanForRace;

use App\Application\Race\Exception\RunnerRaceAccessDeniedException;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use App\Domain\Shared\Bus\QueryHandlerInterface;

final readonly class GetMyNutritionPlanForRaceQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private RunnerRaceReaderInterface $raceReader,
        private NutritionPlanRepositoryInterface $nutritionPlanRepository,
    ) {
    }

    public function __invoke(GetMyNutritionPlanForRaceQuery $query): ?string
    {
        if (!$this->raceReader->belongsToRunner($query->runnerRaceId, $query->runnerId)) {
            throw new RunnerRaceAccessDeniedException($query->runnerRaceId, $query->runnerId);
        }

        return $this->nutritionPlanRepository->findByRunnerRaceId($query->runnerRaceId)?->getId();
    }
}
