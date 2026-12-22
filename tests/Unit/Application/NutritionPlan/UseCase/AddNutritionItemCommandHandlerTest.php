<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\NutritionPlan\UseCase;

use App\Application\NutritionPlan\UseCase\AddNutritionItem\AddNutritionItemCommand;
use App\Application\NutritionPlan\UseCase\AddNutritionItem\AddNutritionItemCommandHandler;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Application\Shared\IdGeneratorInterface;
use App\Domain\Food\Entity\Brand;
use App\Domain\Food\Entity\Food;
use App\Domain\Food\Entity\IngestionType;
use App\Domain\Food\Repository\FoodsCatalog;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class AddNutritionItemCommandHandlerTest extends TestCase
{
    public function testAddingSameFoodTwiceMergesQuantities(): void
    {
        $plan = NutritionPlan::create('plan', 'race', ['segment'], static fn (int $position): string => 'segment-plan', 'Plan');
        $food = new Food('food', new Brand('brand', 'Brand'), 'Gel', 25, IngestionType::Solid, 100);
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->willReturn($plan);
        $plans->expects($this->exactly(2))->method('update')->with($plan);
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->method('belongsToRunner')->willReturn(true);
        $foods = $this->createMock(FoodsCatalog::class);
        $foods->method('get')->willReturn($food);
        $ids = $this->createMock(IdGeneratorInterface::class);
        $ids->method('generate')->willReturnOnConsecutiveCalls('first', 'second');
        $handler = new AddNutritionItemCommandHandler($plans, $races, $foods, $ids);
        $handler(new AddNutritionItemCommand('runner', 'plan', 'segment', 'food', 2));
        $handler(new AddNutritionItemCommand('runner', 'plan', 'segment', 'food', 3));
        $items = array_values($plan->getSegmentPlan('segment')->getNutritionItems());
        $this->assertCount(1, $items);
        $this->assertSame('first', $items[0]->getId());
        $this->assertSame(5, $items[0]->getQuantity());
        $this->assertSame(125, $plan->totalCarbs()->grams);
    }

    public function testItAddsSnapshotOfFoodToOwnedPlanSegment(): void
    {
        $plan = NutritionPlan::create(
            id: 'plan-id',
            runnerRaceId: 'race-id',
            orderedSegmentIds: ['segment-id'],
            idGenerator: static fn (int $position): string => 'segment-plan-id',
            name: 'Plan',
        );
        $food = new Food('food-id', new Brand('brand-id', 'Brand'), 'Gel', 25, IngestionType::Solid, 100);

        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->expects($this->once())->method('get')->with('plan-id')->willReturn($plan);
        $plans->expects($this->once())->method('update')->with($plan);

        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->expects($this->once())->method('belongsToRunner')->with('race-id', 'runner-id')->willReturn(true);

        $foods = $this->createMock(FoodsCatalog::class);
        $foods->expects($this->once())->method('get')->with('food-id')->willReturn($food);

        $ids = $this->createMock(IdGeneratorInterface::class);
        $ids->expects($this->once())->method('generate')->willReturn('nutrition-item-id');

        $handler = new AddNutritionItemCommandHandler($plans, $races, $foods, $ids);

        $handler(new AddNutritionItemCommand('runner-id', 'plan-id', 'segment-id', 'food-id', 2));

        $items = $plan->getSegmentPlan('segment-id')->getNutritionItems();
        $this->assertCount(1, $items);
        $this->assertSame('nutrition-item-id', $items[0]->getId());
        $this->assertSame('Gel', $items[0]->getName());
        $this->assertSame(2, $items[0]->getQuantity());
        $this->assertSame(50, $items[0]->totalCarbs()->grams);
    }
}
