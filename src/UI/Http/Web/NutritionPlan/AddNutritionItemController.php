<?php

declare(strict_types=1);

namespace App\UI\Http\Web\NutritionPlan;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\AddNutritionItem\AddNutritionItemCommand;
use App\Domain\Food\Exception\FoodNotFoundException;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Domain\NutritionPlan\Exception\NutritionPlanNotFoundException;
use App\Infrastructure\Shared\Bus\CommandBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/nutrition-plans/{nutritionPlanId}/segments/{segmentId}/items', name: 'app.nutrition_plan.item.add', methods: ['POST'])]
final class AddNutritionItemController extends AbstractController
{
    public function __construct(private readonly CommandBus $commandBus, private readonly NutritionPlanMutationResponse $mutationResponse)
    {
    }

    public function __invoke(#[CurrentUser] UserAdapter $userAdapter, Request $request, string $nutritionPlanId, string $segmentId): Response
    {
        $runnerId = $userAdapter->getUser()->id;
        $error = null;
        if (!$this->isCsrfTokenValid('nutrition_plan_add_item_'.$nutritionPlanId.'_'.$segmentId, $request->request->getString('_token'))) {
            $error = 'La requête n’est pas valide.';
        } else {
            $foodId = trim($request->request->getString('foodId'));
            $quantity = $request->request->getInt('quantity');
            if ('' === $foodId || $quantity < 1 || $quantity > NutritionItem::MAX_QUANTITY) {
                $error = 'Choisissez un aliment et une quantité comprise entre 1 et 2 147 483 647.';
            } else {
                try {
                    $this->commandBus->dispatch(new AddNutritionItemCommand($runnerId, $nutritionPlanId, $segmentId, $foodId, $quantity));
                } catch (FoodNotFoundException) {
                    $error = 'Cet aliment n’existe plus dans le catalogue.';
                } catch (NutritionPlanAccessDeniedException|NutritionPlanNotFoundException) {
                    throw $this->createNotFoundException();
                } catch (\DomainException) {
                    $error = 'Impossible d’ajouter cet aliment.';
                }
            }
        }

        return $this->mutationResponse->respond($request, $runnerId, $nutritionPlanId, $error);
    }
}
