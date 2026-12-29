<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\ParcelId;
use Test\TinyBlocks\BuildingBlocks\Models\VersionedMembershipId;
use Test\TinyBlocks\BuildingBlocks\Models\WalletId;
use TinyBlocks\Uuid\AnyUuid;

final class JsonIdentityBehaviorTest extends TestCase
{
    public function testToJsonThenGivesTheTextJsonEncodeWrites(): void
    {
        /** @Given an identity */
        $walletId = new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'));

        /** @When converting it to JSON */
        $json = $walletId->toJson();

        /** @Then it is the text of the identifier */
        self::assertSame('"0190b9a4-7a2c-7000-8000-000000000001"', $json);

        /** @And json_encode writes the same */
        self::assertSame(json_encode($walletId), $json);
    }

    public function testJsonSerializeWhenIdentityIsSingleThenWritesTheValue(): void
    {
        /** @Given a single identity that wraps an identifier in a private field */
        $walletId = new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'));

        /** @When encoding it as JSON */
        $json = json_encode($walletId);

        /** @Then it is written as the text of the identifier */
        self::assertSame('"0190b9a4-7a2c-7000-8000-000000000001"', $json);
    }

    public function testJsonSerializeWhenIdentityIsCompoundThenWritesEveryField(): void
    {
        /** @Given a compound identity with a public and a private field */
        $membershipId = new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 3);

        /** @When encoding it as JSON */
        $json = (string)json_encode($membershipId);

        /** @Then every field is written, keyed by its name */
        self::assertEquals(['tenantId' => 'acme', 'aggregateVersion' => 3], json_decode($json, true));
    }

    public function testJsonSerializeWhenIdentityHoldsAForeignUuidThenWritesItsText(): void
    {
        /** @Given a UUID of another library */
        $uuid = AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001');

        /** @When encoding an identity that holds it as JSON */
        $json = json_encode(new ParcelId(value: $uuid));

        /** @Then the UUID is written as its text */
        self::assertSame('{"value":"0190b9a4-7a2c-7000-8000-000000000001"}', $json);
    }
}
