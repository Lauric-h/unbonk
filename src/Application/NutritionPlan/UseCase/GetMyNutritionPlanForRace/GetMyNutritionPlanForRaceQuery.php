<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\GetMyNutritionPlanForRace;

use App\Domain\Shared\Bus\QueryInterface;

final readonly class GetMyNutritionPlanForRaceQuery implements QueryInterface
{
    public function __construct(
        public string $runnerId,
        public string $runnerRaceId,
    ) {
    }
}
