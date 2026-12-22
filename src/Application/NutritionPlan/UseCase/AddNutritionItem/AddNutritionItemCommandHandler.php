<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\AddNutritionItem;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Application\Shared\IdGeneratorInterface;
use App\Domain\Food\Repository\FoodsCatalog;
use App\Domain\NutritionPlan\Entity\Carbs;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use App\Domain\Shared\Bus\CommandHandlerInterface;

final readonly class AddNutritionItemCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private NutritionPlanRepositoryInterface $nutritionPlanRepository,
        private RunnerRaceReaderInterface $runnerRaceReader,
        private FoodsCatalog $foodsCatalog,
        private IdGeneratorInterface $idGenerator,
    ) {
    }

    public function __invoke(AddNutritionItemCommand $command): void
    {
        $plan = $this->nutritionPlanRepository->get($command->nutritionPlanId);

        if (!$this->runnerRaceReader->belongsToRunner($plan->getRunnerRaceId(), $command->runnerId)) {
            throw new NutritionPlanAccessDeniedException($command->runnerId);
        }

        $food = $this->foodsCatalog->get($command->foodId);

        $plan->addNutritionItem(
            $command->segmentId,
            new NutritionItem(
                id: $this->idGenerator->generate(),
                foodCatalogId: $food->id,
                name: $food->name,
                carbsPerUnit: Carbs::fromGrams($food->carbs),
                quantity: $command->quantity,
            ),
        );

        $this->nutritionPlanRepository->update($plan);
    }
}
