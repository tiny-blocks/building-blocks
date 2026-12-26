<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\VersionedMembershipId;
use Test\TinyBlocks\BuildingBlocks\Models\WalletId;
use TinyBlocks\BuildingBlocks\Uuid;

final class JsonIdentityBehaviorTest extends TestCase
{
    public function testJsonSerializeWhenIdentityIsSingleThenWritesTheValue(): void
    {
        /** @Given a single identity that wraps an identifier in a private field */
        $walletId = new WalletId(value: Uuid::from(value: '0190b9a4-7a2c-7000-8000-000000000001'));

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
}
