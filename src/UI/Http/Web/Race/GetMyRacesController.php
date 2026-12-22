<?php

namespace App\UI\Http\Web\Race;

use App\Application\Race\UseCase\GetMyRaces\GetMyRacesQuery;
use App\Application\Race\UseCase\GetMyRaces\RacePeriodFilter;
use App\Application\Race\UseCase\GetMyRaces\RacePlanFilter;
use App\Application\Race\UseCase\GetMyRaces\RaceSort;
use App\Application\Race\UseCase\GetMyRaces\ReadModel\MyRacesListReadModel;
use App\Application\Shared\Pagination;
use App\Infrastructure\Shared\Bus\QueryBus;
use App\Infrastructure\User\Security\UserAdapter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/my-races', name: 'app.my_races.list', methods: ['GET'])]
final class GetMyRacesController extends AbstractController
{
    public function __construct(private QueryBus $queryBus)
    {
    }

    public function __invoke(
        Request $request,
        #[CurrentUser]
        UserAdapter $user,
    ): Response {
        $params = $request->query->all();
        $filter = RacePeriodFilter::tryFrom(is_string($params['filter'] ?? null) ? $params['filter'] : '') ?? RacePeriodFilter::Upcoming;
        $search = trim(is_string($params['q'] ?? null) ? $params['q'] : '');
        $sort = RaceSort::tryFrom(is_string($params['sort'] ?? null) ? $params['sort'] : '') ?? RaceSort::DateAsc;
        $planFilter = RacePlanFilter::tryFrom(is_string($params['plan'] ?? null) ? $params['plan'] : '') ?? RacePlanFilter::All;

        /** @var MyRacesListReadModel $result */
        $result = $this->queryBus->query(new GetMyRacesQuery(
            runnerId: $user->getUser()->id,
            filter: $filter,
            search: $search,
            sort: $sort,
            page: Pagination::normalizePage($params['page'] ?? 1),
            planFilter: $planFilter,
        ));

        $template = 'true' === $request->headers->get('HX-Request')
            ? 'race/_my_races_list_panel.html.twig'
            : 'race/my_races_list.html.twig';
        $response = $this->render($template, [
            'result' => $result,
            'filter' => $filter->value,
            'search' => $search,
            'sort' => $sort->value,
            'planFilter' => $planFilter->value,
        ]);
        $response->setVary('HX-Request', false);

        return $response;
    }
}
