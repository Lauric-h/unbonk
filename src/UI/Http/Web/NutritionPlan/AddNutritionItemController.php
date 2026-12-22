<?php

declare(strict_types=1);

namespace App\UI\Http\Web\NutritionPlan;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\AddNutritionItem\AddNutritionItemCommand;
use App\Domain\Food\Exception\FoodNotFoundException;
use App\Infrastructure\Shared\Bus\CommandBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/nutrition-plans/{nutritionPlanId}/segments/{segmentId}/items', name: 'app.nutrition_plan.item.add', methods: ['POST'])]
final class AddNutritionItemController extends AbstractController
{
    public function __construct(private readonly CommandBus $commandBus)
    {
    }

    public function __invoke(
        #[CurrentUser]
        UserAdapter $userAdapter,
        Request $request,
        string $nutritionPlanId,
        string $segmentId,
    ): RedirectResponse {
        $redirect = ['nutritionPlanId' => $nutritionPlanId];

        if (!$this->isCsrfTokenValid(
            'nutrition_plan_add_item_'.$nutritionPlanId.'_'.$segmentId,
            $request->request->getString('_token'),
        )) {
            $this->addFlash('error', 'La requête n’est pas valide.');

            return $this->redirectToRoute('app.nutrition_plan.get', $redirect);
        }

        $foodId = trim($request->request->getString('foodId'));
        $quantity = $request->request->getInt('quantity');

        if ('' === $foodId || $quantity < 1) {
            $this->addFlash('error', 'Choisissez un aliment et une quantité valide.');

            return $this->redirectToRoute('app.nutrition_plan.get', $redirect);
        }

        try {
            $this->commandBus->dispatch(new AddNutritionItemCommand(
                runnerId: $userAdapter->getUser()->id,
                nutritionPlanId: $nutritionPlanId,
                segmentId: $segmentId,
                foodId: $foodId,
                quantity: $quantity,
            ));
        } catch (FoodNotFoundException) {
            $this->addFlash('error', 'Cet aliment n’existe plus dans le catalogue.');
        } catch (NutritionPlanAccessDeniedException) {
            throw $this->createNotFoundException();
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app.nutrition_plan.get', $redirect);
    }
}
