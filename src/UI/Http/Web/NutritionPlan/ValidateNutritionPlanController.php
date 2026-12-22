<?php

declare(strict_types=1);

namespace App\UI\Http\Web\NutritionPlan;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\ValidateNutritionPlan\ValidateNutritionPlanCommand;
use App\Domain\NutritionPlan\Exception\NutritionPlanNotFoundException;
use App\Infrastructure\Shared\Bus\CommandBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/nutrition-plans/{nutritionPlanId}/validate', name: 'app.nutrition_plan.validate', methods: ['POST'])]
final class ValidateNutritionPlanController extends AbstractController
{
    public function __construct(private readonly CommandBus $commandBus)
    {
    }

    public function __invoke(#[CurrentUser] UserAdapter $userAdapter, Request $request, string $nutritionPlanId): RedirectResponse
    {
        $redirect = ['nutritionPlanId' => $nutritionPlanId];
        if (!$this->isCsrfTokenValid('nutrition_plan_validate_'.$nutritionPlanId, $request->request->getString('_token'))) {
            $this->addFlash('error', 'La requête n’est pas valide.');

            return $this->redirectToRoute('app.nutrition_plan.get', $redirect);
        }

        try {
            $this->commandBus->dispatch(new ValidateNutritionPlanCommand($userAdapter->getUser()->id, $nutritionPlanId));
        } catch (NutritionPlanAccessDeniedException|NutritionPlanNotFoundException) {
            throw $this->createNotFoundException();
        }

        return $this->redirectToRoute('app.nutrition_plan.get', $redirect);
    }
}
