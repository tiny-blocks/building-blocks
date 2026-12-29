<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Aggregate\ModelVersion;
use TinyBlocks\BuildingBlocks\Event\EventType;
use TinyBlocks\BuildingBlocks\Event\Revision;
use TinyBlocks\BuildingBlocks\Utc;

final class JsonTest extends TestCase
{
    #[DataProvider('writtenForms')]
    public function testToJsonThenGivesTheTextJsonEncodeWrites(
        string $expected,
        AggregateVersion|EventType|ModelVersion|Revision|Utc $value
    ): void {
        /** @Given a value of the library */
        /** @When converting it to JSON */
        $json = $value->toJson();

        /** @Then it is written in its scalar form */
        self::assertSame($expected, $json);

        /** @And json_encode writes the same */
        self::assertSame(json_encode($value), $json);
    }

    public static function writtenForms(): array
    {
        return [
            'Utc'              => [
                '"2026-02-17T10:30:00.123456+00:00"',
                Utc::fromIso8601(value: '2026-02-17T10:30:00.123456+00:00')
            ],
            'Revision'         => ['2', Revision::of(value: 2)],
            'EventType'        => ['"ParcelScanned"', EventType::fromString(value: 'ParcelScanned')],
            'ModelVersion'     => ['7', ModelVersion::of(value: 7)],
            'AggregateVersion' => ['5', AggregateVersion::of(value: 5)]
        ];
    }
}
