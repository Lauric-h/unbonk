<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\ValidateNutritionPlan;

use App\Domain\Shared\Bus\CommandInterface;

final readonly class ValidateNutritionPlanCommand implements CommandInterface
{
    public function __construct(public string $runnerId, public string $nutritionPlanId)
    {
    }
}
