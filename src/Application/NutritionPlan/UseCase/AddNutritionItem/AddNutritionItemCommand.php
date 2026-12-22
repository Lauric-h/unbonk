<?php

declare(strict_types=1);

namespace App\Application\NutritionPlan\UseCase\AddNutritionItem;

use App\Domain\Shared\Bus\CommandInterface;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class AddNutritionItemCommand implements CommandInterface
{
    public function __construct(
        #[Assert\NotBlank]
        public string $runnerId,
        #[Assert\NotBlank]
        public string $nutritionPlanId,
        #[Assert\NotBlank]
        public string $segmentId,
        #[Assert\NotBlank]
        public string $foodId,
        #[Assert\Positive]
        public int $quantity,
    ) {
    }
}
