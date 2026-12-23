<?php

declare(strict_types=1);

namespace App\UI\Http\Web\Race;

use App\Application\Race\Exception\RaceCatalogUnavailableException;
use App\Application\Race\UseCase\ListCatalogRaces\ListCatalogRacesQuery;
use App\Application\Race\UseCase\ListCatalogRaces\ReadModel\CatalogRacesReadModel;
use App\Application\Shared\Pagination;
use App\Infrastructure\Shared\Bus\QueryBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/catalog/events', name: 'app.catalog.event.list', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
final class ListCatalogEventsController extends AbstractController
{
    public function __construct(private readonly QueryBus $queryBus)
    {
    }

    public function __invoke(Request $request, #[CurrentUser] UserAdapter $user): Response
    {
        $params = $request->query->all();
        $search = isset($params['q']) && is_string($params['q']) ? trim($params['q']) : '';
        $distance = isset($params['distance']) && is_string($params['distance']) && ctype_digit($params['distance']) && (string) (int) $params['distance'] === $params['distance'] ? (int) $params['distance'] : null;
        try {
            /** @var CatalogRacesReadModel $result */
            $result = $this->queryBus->query(new ListCatalogRacesQuery($user->getUser()->id, $search, $distance, $params['page'] ?? 1));
        } catch (RaceCatalogUnavailableException) {
            $this->addFlash('error', 'Le catalogue de courses est momentanément indisponible.');
            $result = new CatalogRacesReadModel([], [], new Pagination(0));
        }
        if (null !== $distance && !in_array($distance, $result->distances, true)) {
            $distance = null;
        }

        return $this->render('race/catalog/events.html.twig', [
            'result' => $result,
            'search' => $search,
            'distance' => $distance,
        ]);
    }
}
