<?php

namespace App\UI\Http\Web\Race;

use App\Application\Race\Exception\RaceCatalogUnavailableException;
use App\Application\Race\UseCase\ListCatalogEvents\ListCatalogEventsQuery;
use App\Application\Shared\Pagination;
use App\Infrastructure\Shared\Bus\QueryBus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/catalog/events', name: 'app.catalog.event.list', methods: ['GET'])]
final class ListCatalogEventsController extends AbstractController
{
    public function __construct(private readonly QueryBus $queryBus)
    {
    }

    public function __invoke(Request $request): Response
    {
        try {
            $events = $this->queryBus->query(new ListCatalogEventsQuery());
        } catch (RaceCatalogUnavailableException) {
            $this->addFlash('error', 'Le catalogue de courses est momentanément indisponible.');
            $events = [];
        }

        usort($events, static fn ($a, $b): int => $a->date <=> $b->date ?: $a->name <=> $b->name ?: $a->id <=> $b->id);
        $pagination = new Pagination(count($events), $request->query->all()['page'] ?? 1);

        return $this->render('race/catalog/events.html.twig', [
            'events' => array_slice($events, $pagination->offset, Pagination::PAGE_SIZE),
            'pagination' => $pagination,
        ]);
    }
}
