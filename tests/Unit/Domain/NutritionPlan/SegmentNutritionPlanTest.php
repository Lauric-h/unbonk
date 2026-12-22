<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\NutritionPlan;

use App\Domain\NutritionPlan\Entity\Carbs;
use App\Domain\NutritionPlan\Entity\SegmentNutritionPlan;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class SegmentNutritionPlanTest extends TestCase
{
    public function testTargetCarbsCanBeAbsentAfterDoctrineHydration(): void
    {
        $segmentPlan = (new ReflectionClass(SegmentNutritionPlan::class))->newInstanceWithoutConstructor();
        $targetCarbsGrams = new ReflectionProperty(SegmentNutritionPlan::class, 'targetCarbsGrams');
        $targetCarbsGrams->setValue($segmentPlan, null);

        self::assertNull($segmentPlan->getTargetCarbs());
    }

    public function testTargetCarbsRoundTripsThroughDomainValueObject(): void
    {
        $segmentPlan = new SegmentNutritionPlan('segment-plan-id', 'segment-id', 1, Carbs::fromGrams(60));

        self::assertSame(60, $segmentPlan->getTargetCarbs()?->grams);

        $segmentPlan->setTargetCarbs(null);

        self::assertNull($segmentPlan->getTargetCarbs());
    }
}
