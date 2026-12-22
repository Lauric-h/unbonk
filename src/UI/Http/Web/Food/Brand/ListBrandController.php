<?php

namespace App\UI\Http\Web\Food\Brand;

use App\Application\Food\UseCase\ListBrand\ListBrandQuery;
use App\Application\Shared\Pagination;
use App\Infrastructure\Shared\Bus\QueryBus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/brands', name: 'app.brand.list')]
final class ListBrandController extends AbstractController
{
    public function __construct(private readonly QueryBus $queryBus)
    {
    }

    public function __invoke(Request $request): Response
    {
        return $this->render('food/list_brand.html.twig', [
            'list' => $this->queryBus->query(new ListBrandQuery(Pagination::normalizePage($request->query->all()['page'] ?? 1))),
        ]);
    }
}
