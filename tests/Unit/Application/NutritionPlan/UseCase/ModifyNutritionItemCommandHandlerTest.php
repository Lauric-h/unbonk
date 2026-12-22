<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\NutritionPlan\UseCase;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\DeleteNutritionItem\DeleteNutritionItemCommand;
use App\Application\NutritionPlan\UseCase\DeleteNutritionItem\DeleteNutritionItemCommandHandler;
use App\Application\NutritionPlan\UseCase\UpdateNutritionItem\UpdateNutritionItemCommand;
use App\Application\NutritionPlan\UseCase\UpdateNutritionItem\UpdateNutritionItemCommandHandler;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Domain\NutritionPlan\Entity\Carbs;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ModifyNutritionItemCommandHandlerTest extends TestCase
{
    public function testUpdateAndDeleteRecalculateTotals(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->willReturn($plan);
        $plans->expects($this->exactly(2))->method('update')->with($plan);
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->method('belongsToRunner')->with('race', 'runner')->willReturn(true);
        (new UpdateNutritionItemCommandHandler($plans, $races))(new UpdateNutritionItemCommand('runner', 'plan', 'segment', 'item', 3));
        self::assertSame(60, $plan->totalCarbs()->grams);
        (new DeleteNutritionItemCommandHandler($plans, $races))(new DeleteNutritionItemCommand('runner', 'plan', 'segment', 'item'));
        self::assertSame(0, $plan->totalCarbs()->grams);
        self::assertSame([], $plan->getSegmentPlan('segment')->getNutritionItems());
    }

    public function testUpdateRejectsInvalidQuantity(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->willReturn($plan);
        $plans->expects($this->never())->method('update');
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->method('belongsToRunner')->willReturn(true);
        $this->expectException(\DomainException::class);
        (new UpdateNutritionItemCommandHandler($plans, $races))(new UpdateNutritionItemCommand('runner', 'plan', 'segment', 'item', 0));
    }

    public function testUpdateRejectsQuantityBeyondIntegerColumnRange(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->willReturn($plan);
        $plans->expects($this->never())->method('update');
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->method('belongsToRunner')->willReturn(true);
        $this->expectException(\DomainException::class);
        (new UpdateNutritionItemCommandHandler($plans, $races))(new UpdateNutritionItemCommand('runner', 'plan', 'segment', 'item', \App\Domain\NutritionPlan\Entity\NutritionItem::MAX_QUANTITY + 1));
    }

    public function testUpdateRejectsAnotherRunnersPlan(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->willReturn($plan);
        $plans->expects($this->never())->method('update');
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->method('belongsToRunner')->with('race', 'intruder')->willReturn(false);
        $this->expectException(NutritionPlanAccessDeniedException::class);
        (new UpdateNutritionItemCommandHandler($plans, $races))(new UpdateNutritionItemCommand('intruder', 'plan', 'segment', 'item', 2));
    }

    public function testDeleteRejectsAnotherRunnersPlan(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->willReturn($plan);
        $plans->expects($this->never())->method('update');
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->method('belongsToRunner')->with('race', 'intruder')->willReturn(false);
        $this->expectException(NutritionPlanAccessDeniedException::class);
        (new DeleteNutritionItemCommandHandler($plans, $races))(new DeleteNutritionItemCommand('intruder', 'plan', 'segment', 'item'));
    }

    public function testCannotMutateItemInAnotherSegment(): void
    {
        $plan = $this->plan();
        $this->expectException(\DomainException::class);
        $plan->removeNutritionItem('other', 'item');
    }

    private function plan(): NutritionPlan
    {
        $plan = NutritionPlan::create('plan', 'race', ['segment', 'other'], static fn (int $position): string => 'segment-plan-'.$position, 'Plan');
        $plan->addNutritionItem('segment', new NutritionItem('item', 'food', 'Gel', Carbs::fromGrams(20), 1));

        return $plan;
    }
}
