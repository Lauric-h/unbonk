<?php

namespace App\UI\Http\Web\Food\Food;

use App\Application\Food\UseCase\ListFood\ListFoodQuery;
use App\Application\Shared\Pagination;
use App\Infrastructure\Shared\Bus\QueryBus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/foods', name: 'app.food.list')]
final class ListFoodController extends AbstractController
{
    public function __construct(private readonly QueryBus $queryBus)
    {
    }

    public function __invoke(Request $request): Response
    {
        return $this->render('food/list_food.html.twig', [
            'list' => $this->queryBus->query(new ListFoodQuery(page: Pagination::normalizePage($request->query->all()['page'] ?? 1))),
        ]);
    }
}
