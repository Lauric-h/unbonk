<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\NutritionPlan;

use App\Domain\NutritionPlan\Entity\Carbs;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Domain\NutritionPlan\Entity\SegmentNutritionPlan;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;

final class SegmentNutritionPlanTest extends TestCase
{
    public function testAddingFoodCombinesLegacyDuplicatesAndPreservesFirstSnapshot(): void
    {
        $segment = new SegmentNutritionPlan('plan', 'segment', 1);
        $items = new ArrayCollection([
            new NutritionItem('first', 'food', 'Original', Carbs::fromGrams(20), 2),
            new NutritionItem('second', 'food', 'Old', Carbs::fromGrams(30), 3),
            new NutritionItem('third', 'food', 'Old', Carbs::fromGrams(30), 1),
        ]);
        new \ReflectionProperty(SegmentNutritionPlan::class, 'nutritionItems')->setValue($segment, $items);
        $segment->addNutritionItem(new NutritionItem('new', 'food', 'New', Carbs::fromGrams(40), 2));
        $result = array_values($segment->getNutritionItems());
        $this->assertCount(1, $result);
        $this->assertSame('first', $result[0]->getId());
        $this->assertSame('Original', $result[0]->getName());
        $this->assertSame(8, $result[0]->getQuantity());
        $this->assertSame(160, $segment->totalCarbs()->grams);
    }

    public function testAddingQuantityBeyondIntegerColumnRangeIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        new NutritionItem('item', 'food', 'Gel', Carbs::fromGrams(20), NutritionItem::MAX_QUANTITY + 1);
    }

    public function testMergingQuantityBeyondIntegerColumnRangeIsRejected(): void
    {
        $segment = new SegmentNutritionPlan('plan', 'segment', 1);
        $segment->addNutritionItem(new NutritionItem('first', 'food', 'Gel', Carbs::fromGrams(20), NutritionItem::MAX_QUANTITY));

        $this->expectException(\DomainException::class);
        $segment->addNutritionItem(new NutritionItem('second', 'food', 'Gel', Carbs::fromGrams(20), 1));
    }

    public function testTargetCarbsCanBeAbsentAfterDoctrineHydration(): void
    {
        $segmentPlan = new \ReflectionClass(SegmentNutritionPlan::class)->newInstanceWithoutConstructor();
        $targetCarbsGrams = new \ReflectionProperty(SegmentNutritionPlan::class, 'targetCarbsGrams');
        $targetCarbsGrams->setValue($segmentPlan, null);

        $this->assertNotInstanceOf(Carbs::class, $segmentPlan->getTargetCarbs());
    }

    public function testTargetCarbsRoundTripsThroughDomainValueObject(): void
    {
        $segmentPlan = new SegmentNutritionPlan('segment-plan-id', 'segment-id', 1, Carbs::fromGrams(60));

        $this->assertSame(60, $segmentPlan->getTargetCarbs()?->grams);

        $segmentPlan->setTargetCarbs(null);

        $this->assertNotInstanceOf(Carbs::class, $segmentPlan->getTargetCarbs());
    }
}
