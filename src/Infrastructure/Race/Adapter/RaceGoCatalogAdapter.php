<?php

declare(strict_types=1);

namespace App\Infrastructure\Race\Adapter;

use App\Application\Race\Exception\CatalogEventNotFoundException;
use App\Application\Race\Exception\CatalogRaceNotFoundException;
use App\Application\Race\Exception\RaceCatalogUnavailableException;
use App\Application\Race\Port\RaceCatalogPort;
use App\Application\Race\ReadModel\CatalogAidStationReadModel;
use App\Application\Race\ReadModel\CatalogEventReadModel;
use App\Application\Race\ReadModel\CatalogRaceReadModel;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class RaceGoCatalogAdapter implements RaceCatalogPort
{
    private const string API_PATH = '/api';
    private const int METERS_PER_KILOMETER = 1000;
    private const int MINUTES_PER_HOUR = 60;

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $baseUrl,
    ) {
    }

    /**
     * @return CatalogEventReadModel[]
     */
    public function listAllEvents(): array
    {
        $data = $this->request('/events');

        return array_map(
            fn (mixed $event): CatalogEventReadModel => $this->mapEvent($this->asArray($event, 'event')),
            $data,
        );
    }

    public function getEvent(string $eventId): CatalogEventReadModel
    {
        $data = $this->request(
            '/events/'.rawurlencode($eventId),
            new CatalogEventNotFoundException($eventId),
        );

        return $this->mapEvent($data);
    }

    public function getRace(string $eventId, string $raceId): CatalogRaceReadModel
    {
        $data = $this->request(
            '/events/'.rawurlencode($eventId).'/races/'.rawurlencode($raceId),
            new CatalogRaceNotFoundException($eventId, $raceId),
        );

        return $this->mapRace($data, $eventId, $this->getEvent($eventId)->name);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function mapEvent(array $data): CatalogEventReadModel
    {
        $date = $this->asArray($data['date'] ?? null, 'event.date');
        $location = $this->location($data['location'] ?? null, 'event.location');
        $races = array_map(
            fn (mixed $race): CatalogRaceReadModel => $this->mapRace(
                $this->asArray($race, 'event.races[]'),
                $this->string($data['id'] ?? null, 'event.id'),
                $this->string($data['name'] ?? null, 'event.name'),
            ),
            $this->asArray($data['races'] ?? [], 'event.races'),
        );

        return new CatalogEventReadModel(
            id: $this->string($data['id'] ?? null, 'event.id'),
            name: $this->string($data['name'] ?? null, 'event.name'),
            location: $location,
            date: $this->date($date['start_date'] ?? null, 'event.date.start_date'),
            url: $this->nullableString($data['url'] ?? null, 'event.url'),
            races: $races,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function mapRace(array $data, string $eventId, ?string $eventName): CatalogRaceReadModel
    {
        $raceEventId = $this->nullableString($data['event_id'] ?? null, 'race.event_id') ?? $eventId;
        $startLocation = $this->location($data['start_location'] ?? null, 'race.start_location');
        $finishLocation = $this->location($data['finish_location'] ?? null, 'race.finish_location');
        $aidStations = array_map(
            fn (mixed $aidStation): CatalogAidStationReadModel => $this->mapAidStation(
                $this->asArray($aidStation, 'race.aid_stations[]'),
            ),
            $this->asArray($data['aid_stations'] ?? [], 'race.aid_stations'),
        );

        return new CatalogRaceReadModel(
            id: $this->string($data['id'] ?? null, 'race.id'),
            eventId: $raceEventId,
            eventName: $eventName ?? $this->string($data['event_name'] ?? null, 'race.event_name'),
            name: $this->string($data['name'] ?? null, 'race.name'),
            distanceInMeters: $this->meters($data['length'] ?? null, 'race.length'),
            ascent: $this->integer($data['ascent'] ?? null, 'race.ascent'),
            descent: $this->integer($data['descent'] ?? null, 'race.descent'),
            startDateTime: $this->date($data['date'] ?? null, 'race.date'),
            maxDurationInMinutes: $this->minutes($data['max_duration_hours'] ?? null, 'race.max_duration_hours'),
            url: $this->nullableString($data['url'] ?? null, 'race.url'),
            startLocation: $startLocation,
            finishLocation: $finishLocation,
            aidStations: $aidStations,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function mapAidStation(array $data): CatalogAidStationReadModel
    {
        return new CatalogAidStationReadModel(
            id: $this->string($data['id'] ?? null, 'aid_station.id'),
            name: $this->string($data['name'] ?? null, 'aid_station.name'),
            location: $this->nullableString($data['location'] ?? null, 'aid_station.location') ?? '',
            distanceFromStartInMeters: $this->meters($data['distance_from_start'] ?? null, 'aid_station.distance_from_start'),
            ascentFromStart: $this->integer($data['ascent_from_start'] ?? null, 'aid_station.ascent_from_start'),
            descentFromStart: $this->integer($data['descent_from_start'] ?? null, 'aid_station.descent_from_start'),
            cutoffOffsetInMinutes: $this->minutes($data['cutoff_time_in_hour'] ?? null, 'aid_station.cutoff_time_in_hour'),
            assistanceAllowed: (bool) ($data['assistance_allowed'] ?? false),
        );
    }

    /**
     * Race-Go exposes race distances in kilometres and cutoff values in hours.
     * The application read models use metres and minutes.
     *
     * @return array<string, mixed>
     */
    private function request(string $path, ?\Throwable $notFound = null): array
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                rtrim($this->baseUrl, '/').self::API_PATH.$path,
                ['headers' => ['Accept' => 'application/json']],
            );
            $statusCode = $response->getStatusCode();
            if (404 === $statusCode && null !== $notFound) {
                throw $notFound;
            }

            $payload = $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw new RaceCatalogUnavailableException('Race-Go catalogue request failed.', 0, $exception);
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RaceCatalogUnavailableException(sprintf(
                'Race-Go catalogue returned HTTP %d.',
                $statusCode,
            ));
        }

        if (true !== ($payload['success'] ?? false) || !array_key_exists('data', $payload)) {
            throw new RaceCatalogUnavailableException('Race-Go catalogue returned an invalid response.');
        }

        return $this->asArray($payload['data'], 'response.data');
    }

    /**
     * @return array<string, mixed>
     */
    private function asArray(mixed $value, string $field): array
    {
        if (!is_array($value)) {
            throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" must be an object or array.', $field));
        }

        return $value;
    }

    private function string(mixed $value, string $field): string
    {
        if (is_int($value) || is_string($value)) {
            return (string) $value;
        }

        throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" is required.', $field));
    }

    private function nullableString(mixed $value, string $field): ?string
    {
        if (null === $value) {
            return null;
        }

        if (is_int($value) || is_string($value)) {
            return (string) $value;
        }

        throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" must be a string.', $field));
    }

    private function integer(mixed $value, string $field): int
    {
        if (is_int($value) || (is_float($value) && floor($value) === $value)) {
            return (int) $value;
        }

        throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" must be an integer.', $field));
    }

    private function meters(mixed $value, string $field): int
    {
        if (!is_int($value) && !is_float($value)) {
            throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" must be numeric.', $field));
        }

        return (int) round($value * self::METERS_PER_KILOMETER);
    }

    private function minutes(mixed $value, string $field): ?int
    {
        if (null === $value) {
            return null;
        }

        if (!is_int($value) && !is_float($value)) {
            throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" must be numeric.', $field));
        }

        return (int) round($value * self::MINUTES_PER_HOUR);
    }

    private function date(mixed $value, string $field): \DateTimeImmutable
    {
        if (!is_string($value) || '' === trim($value)) {
            throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" must be a date.', $field));
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception $exception) {
            throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s" is not a valid date.', $field), 0, $exception);
        }
    }

    private function location(mixed $value, string $field): string
    {
        $location = $this->asArray($value, $field);
        $parts = array_filter([
            $this->nullableString($location['city'] ?? null, $field.'.city'),
            $this->nullableString($location['region'] ?? null, $field.'.region'),
            $this->nullableString($location['country'] ?? null, $field.'.country'),
        ], static fn (?string $part): bool => null !== $part && '' !== trim($part));

        if ([] === $parts) {
            throw new RaceCatalogUnavailableException(sprintf('Race-Go field "%s.city" is required.', $field));
        }

        return implode(', ', $parts);
    }
}
