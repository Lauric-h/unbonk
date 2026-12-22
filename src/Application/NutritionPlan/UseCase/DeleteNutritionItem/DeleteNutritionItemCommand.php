<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\DeleteNutritionItem;

use App\Domain\Shared\Bus\CommandInterface;

final readonly class DeleteNutritionItemCommand implements CommandInterface
{
    public function __construct(
        public string $runnerId,
        public string $nutritionPlanId,
        public string $segmentId,
        public string $itemId,
    ) {
    }
}
