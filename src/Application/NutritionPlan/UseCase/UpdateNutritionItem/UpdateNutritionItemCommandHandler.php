<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\UpdateNutritionItem;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use App\Domain\Shared\Bus\CommandHandlerInterface;

final readonly class UpdateNutritionItemCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private NutritionPlanRepositoryInterface $nutritionPlanRepository,
        private RunnerRaceReaderInterface $runnerRaceReader,
    ) {
    }

    public function __invoke(UpdateNutritionItemCommand $command): void
    {
        $plan = $this->nutritionPlanRepository->get($command->nutritionPlanId);
        if (!$this->runnerRaceReader->belongsToRunner($plan->getRunnerRaceId(), $command->runnerId)) {
            throw new NutritionPlanAccessDeniedException($command->runnerId);
        }
        $plan->changeNutritionItemQuantity($command->segmentId, $command->itemId, $command->quantity);
        $this->nutritionPlanRepository->update($plan);
    }
}
