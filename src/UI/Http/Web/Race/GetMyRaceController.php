<?php

namespace App\UI\Http\Web\Race;

use App\Application\NutritionPlan\UseCase\GetMyNutritionPlanForRace\GetMyNutritionPlanForRaceQuery;
use App\Application\Race\Exception\RunnerRaceAccessDeniedException;
use App\Application\Race\Exception\RunnerRaceNotFoundException;
use App\Application\Race\UseCase\GetMyRace\GetMyRaceQuery;
use App\Infrastructure\Shared\Bus\QueryBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/races/{id}/nutrition-plan', name: 'app.my_races.show', methods: ['GET'])]
final class GetMyRaceController extends AbstractController
{
    public function __construct(private QueryBus $queryBus)
    {
    }

    public function __invoke(
        #[CurrentUser]
        UserAdapter $user,
        string $id,
    ): Response {
        try {
            $nutritionPlanId = $this->queryBus->query(new GetMyNutritionPlanForRaceQuery(
                runnerId: $user->getUser()->id,
                runnerRaceId: $id,
            ));
            if (null !== $nutritionPlanId) {
                return $this->redirectToRoute('app.nutrition_plan.get', ['nutritionPlanId' => $nutritionPlanId]);
            }

            $race = $this->queryBus->query(new GetMyRaceQuery(
                runnerId: $user->getUser()->id,
                raceId: $id,
            ));
        } catch (RunnerRaceNotFoundException) {
            throw $this->createNotFoundException('Cette course n\'existe pas.');
        } catch (RunnerRaceAccessDeniedException) {
            throw $this->createNotFoundException('Cette course n\'existe pas.');
        }

        return $this->render('nutrition_plan/my_nutrition_plan.html.twig', [
            'race' => $race,
        ]);
    }
}
