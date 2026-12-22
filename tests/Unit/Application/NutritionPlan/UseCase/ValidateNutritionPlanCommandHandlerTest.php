<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\NutritionPlan\UseCase;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\ValidateNutritionPlan\ValidateNutritionPlanCommand;
use App\Application\NutritionPlan\UseCase\ValidateNutritionPlan\ValidateNutritionPlanCommandHandler;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ValidateNutritionPlanCommandHandlerTest extends TestCase
{
    public function testOwnerValidatesAndUpdatesPlan(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->expects($this->once())->method('get')->with('plan')->willReturn($plan);
        $plans->expects($this->once())->method('update')->with(self::callback(static fn (NutritionPlan $updated): bool => $updated === $plan && $updated->isValidated()));
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->expects($this->once())->method('belongsToRunner')->with('race', 'runner')->willReturn(true);

        (new ValidateNutritionPlanCommandHandler($plans, $races))(new ValidateNutritionPlanCommand('runner', 'plan'));
        $this->assertTrue($plan->isValidated());
    }

    public function testOtherRunnerCannotValidatePlan(): void
    {
        $plan = $this->plan();
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->method('get')->with('plan')->willReturn($plan);
        $plans->expects($this->never())->method('update');
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->expects($this->once())->method('belongsToRunner')->with('race', 'other')->willReturn(false);

        try {
            (new ValidateNutritionPlanCommandHandler($plans, $races))(new ValidateNutritionPlanCommand('other', 'plan'));
            self::fail('Expected access denied.');
        } catch (NutritionPlanAccessDeniedException) {
            $this->assertFalse($plan->isValidated());
        }
    }

    private function plan(): NutritionPlan
    {
        return NutritionPlan::create('plan', 'race', ['segment'], static fn (int $position): string => (string) $position, 'Plan');
    }
}
