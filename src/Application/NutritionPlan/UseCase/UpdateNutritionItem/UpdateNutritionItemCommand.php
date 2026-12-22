<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\UpdateNutritionItem;

use App\Domain\Shared\Bus\CommandInterface;

final readonly class UpdateNutritionItemCommand implements CommandInterface
{
    public function __construct(
        public string $runnerId,
        public string $nutritionPlanId,
        public string $segmentId,
        public string $itemId,
        public int $quantity,
    ) {
    }
}
