<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Race\Adapter;

use App\Application\Race\Exception\CatalogEventNotFoundException;
use App\Infrastructure\Race\Adapter\RaceGoCatalogAdapter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RaceGoCatalogAdapterTest extends TestCase
{
    public function testMapsEventsAndNestedRaces(): void
    {
        $adapter = new RaceGoCatalogAdapter(
            new MockHttpClient([new MockResponse($this->fixture('events.json'))]),
            'http://localhost:8080',
        );

        $events = $adapter->listAllEvents();

        self::assertCount(1, $events);
        self::assertSame('42', $events[0]->id);
        self::assertSame('Chamonix, Auvergne-Rhône-Alpes, France', $events[0]->location);
        self::assertSame('2026-09-12', $events[0]->date->format('Y-m-d'));
        self::assertSame('https://example.test/trail-des-alpes', $events[0]->url);
        self::assertCount(1, $events[0]->races);
        self::assertSame('7', $events[0]->races[0]->id);
        self::assertSame(80_500, $events[0]->races[0]->distanceInMeters);
        self::assertSame(20_250, $events[0]->races[0]->aidStations[0]->distanceFromStartInMeters);
        self::assertSame(270, $events[0]->races[0]->aidStations[0]->cutoffOffsetInMinutes);
    }

    public function testMapsRaceAndLoadsEventName(): void
    {
        $adapter = new RaceGoCatalogAdapter(
            new MockHttpClient([
                new MockResponse($this->fixture('race.json')),
                new MockResponse($this->fixture('event.json')),
            ]),
            'http://localhost:8080',
        );

        $race = $adapter->getRace('42', '7');

        self::assertSame('7', $race->id);
        self::assertSame('42', $race->eventId);
        self::assertSame('Trail des Alpes', $race->eventName);
        self::assertSame('Chamonix, France', $race->startLocation);
        self::assertSame('Annecy, France', $race->finishLocation);
        self::assertSame(990, $race->maxDurationInMinutes);
    }

    public function testMapsNotFoundEvent(): void
    {
        $adapter = new RaceGoCatalogAdapter(
            new MockHttpClient([new MockResponse('', ['http_code' => 404])]),
            'http://localhost:8080',
        );

        $this->expectException(CatalogEventNotFoundException::class);

        $adapter->getEvent('42');
    }

    private function fixture(string $name): string
    {
        $content = file_get_contents(__DIR__.'/fixtures/'.$name);
        self::assertIsString($content);

        return $content;
    }
}
