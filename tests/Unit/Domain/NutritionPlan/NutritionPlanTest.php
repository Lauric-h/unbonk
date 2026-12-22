<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\NutritionPlan;

use App\Domain\NutritionPlan\Entity\NutritionPlan;
use PHPUnit\Framework\TestCase;

final class NutritionPlanTest extends TestCase
{
    public function testValidationIsInitiallyFalseAndIdempotent(): void
    {
        $plan = NutritionPlan::create('plan', 'race', ['segment'], static fn (int $position): string => (string) $position, 'Plan');
        self::assertFalse($plan->isValidated());
        $plan->validate();
        self::assertTrue($plan->isValidated());
        $plan->validate();
        $plan->rename('Updated');
        self::assertTrue($plan->isValidated());
    }
}
