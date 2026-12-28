<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Entity;

use TinyBlocks\BuildingBlocks\Exceptions\MissingIdentityProperty;
use TinyBlocks\BuildingBlocks\Internal\IdentityProperty;

trait EntityBehavior
{
    public function identity(): Identity
    {
        $name = $this->identityName();

        /** @var Identity $identity */
        $identity = (
            $this->{$name}
            ?? IdentityProperty::named(name: $name, class: static::class, viewer: self::class)->valueOf(entity: $this)
        );

        return $identity;
    }

    public function identityName(): string
    {
        $name = $this->identityProperty();

        if (!property_exists($this, $name) && !property_exists(self::class, $name)) {
            throw new MissingIdentityProperty(className: static::class, propertyName: $name);
        }

        return $name;
    }

    public function identityValue(): mixed
    {
        return $this->identity()->identityValue();
    }

    public function identityEquals(Identity $other): bool
    {
        return $this->identity()->equals($other);
    }

    public function sameIdentityOf(Entity $other): bool
    {
        return $this->identityEquals(other: $other->identity());
    }

    /**
     * Returns the property name that holds the entity's identity.
     *
     * <p>Defaults to <code>'id'</code>. Override in entities whose identity property has a different name.</p>
     *
     * @return string The property name backing the identity.
     */
    protected function identityProperty(): string
    {
        return 'id';
    }
}
