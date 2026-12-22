<?php

declare(strict_types=1);

namespace App\UI\Http\Web\NutritionPlan;

use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\DeleteNutritionItem\DeleteNutritionItemCommand;
use App\Application\NutritionPlan\UseCase\UpdateNutritionItem\UpdateNutritionItemCommand;
use App\Domain\NutritionPlan\Exception\NutritionPlanNotFoundException;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Infrastructure\Shared\Bus\CommandBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ModifyNutritionItemController extends AbstractController
{
    public function __construct(private readonly CommandBus $commandBus, private readonly NutritionPlanMutationResponse $mutationResponse)
    {
    }

    #[Route('/nutrition-plans/{nutritionPlanId}/segments/{segmentId}/items/{itemId}/update', name: 'app.nutrition_plan.item.update', defaults: ['operation' => 'update'], methods: ['POST'])]
    #[Route('/nutrition-plans/{nutritionPlanId}/segments/{segmentId}/items/{itemId}/delete', name: 'app.nutrition_plan.item.delete', defaults: ['operation' => 'delete'], methods: ['POST'])]
    public function __invoke(#[CurrentUser] UserAdapter $userAdapter, Request $request, string $nutritionPlanId, string $segmentId, string $itemId, string $operation): Response
    {
        $runnerId = $userAdapter->getUser()->id;
        $error = null;
        if (!$this->isCsrfTokenValid('nutrition_plan_'.$operation.'_item_'.$nutritionPlanId.'_'.$segmentId.'_'.$itemId, $request->request->getString('_token'))) {
            $error = 'La requête n’est pas valide.';
        } else {
            $quantity = 'update' === $operation ? $request->request->getInt('quantity') : 1;
            if ($quantity < 1 || $quantity > NutritionItem::MAX_QUANTITY) {
                $error = 'La quantité doit être comprise entre 1 et 2 147 483 647.';
            } else {
                try {
                    $command = 'update' === $operation
                        ? new UpdateNutritionItemCommand($runnerId, $nutritionPlanId, $segmentId, $itemId, $quantity)
                        : new DeleteNutritionItemCommand($runnerId, $nutritionPlanId, $segmentId, $itemId);
                    $this->commandBus->dispatch($command);
                } catch (NutritionPlanAccessDeniedException|NutritionPlanNotFoundException) {
                    throw $this->createNotFoundException();
                } catch (\DomainException) {
                    $error = 'Impossible de modifier cet aliment.';
                }
            }
        }

        return $this->mutationResponse->respond($request, $runnerId, $nutritionPlanId, $error);
    }
}
