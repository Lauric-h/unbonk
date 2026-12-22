<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\ValidateNutritionPlan;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use App\Domain\Shared\Bus\CommandHandlerInterface;

final readonly class ValidateNutritionPlanCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private NutritionPlanRepositoryInterface $nutritionPlanRepository,
        private RunnerRaceReaderInterface $runnerRaceReader,
    ) {
    }

    public function __invoke(ValidateNutritionPlanCommand $command): void
    {
        $plan = $this->nutritionPlanRepository->get($command->nutritionPlanId);
        if (!$this->runnerRaceReader->belongsToRunner($plan->getRunnerRaceId(), $command->runnerId)) {
            throw new NutritionPlanAccessDeniedException($command->runnerId);
        }

        $plan->validate();
        $this->nutritionPlanRepository->update($plan);
    }
}
