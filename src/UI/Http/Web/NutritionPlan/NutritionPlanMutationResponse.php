<?php

declare(strict_types=1);

namespace App\UI\Http\Web\NutritionPlan;

use App\Application\Food\UseCase\ListFood\ListFoodQuery;
use App\Application\NutritionPlan\Exception\NutritionPlanAccessDeniedException;
use App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\GetMyNutritionPlanQuery;
use App\Domain\NutritionPlan\Exception\NutritionPlanNotFoundException;
use App\Infrastructure\Shared\Bus\QueryBus;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final readonly class NutritionPlanMutationResponse
{
    public function __construct(private QueryBus $queryBus, private Environment $twig, private UrlGeneratorInterface $urls)
    {
    }

    public function respond(Request $request, string $runnerId, string $planId, ?string $error = null): Response
    {
        if ('true' !== $request->headers->get('HX-Request')) {
            if (null !== $error) {
                $session = $request->getSession();
                if (!$session instanceof FlashBagAwareSessionInterface) {
                    throw new \LogicException('Flash messages require a flash-aware session.');
                }
                $session->getFlashBag()->add('error', $error);
            }

            return new RedirectResponse($this->urls->generate('app.nutrition_plan.get', ['nutritionPlanId' => $planId]));
        }

        try {
            $plan = $this->queryBus->query(new GetMyNutritionPlanQuery($runnerId, $planId));
        } catch (HandlerFailedException $exception) {
            $cause = $exception;
            while ($cause instanceof HandlerFailedException && null !== $cause->getPrevious()) {
                $cause = $cause->getPrevious();
            }
            if ($cause instanceof NutritionPlanAccessDeniedException || $cause instanceof NutritionPlanNotFoundException) {
                throw new NotFoundHttpException(previous: $cause);
            }
            throw $exception;
        } catch (NutritionPlanAccessDeniedException|NutritionPlanNotFoundException $exception) {
            throw new NotFoundHttpException(previous: $exception);
        }

        return new Response($this->twig->render('nutrition_plan/_plan_content.html.twig', [
            'nutrition_plan' => $plan,
            'foods' => $this->queryBus->query(new ListFoodQuery()),
            'mutation_error' => $error,
        ]));
    }
}
