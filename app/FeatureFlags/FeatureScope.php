<?php

namespace App\FeatureFlags;

use InvalidArgumentException;
use Laravel\Pennant\Contracts\FeatureScopeSerializeable;
use Laravel\Pennant\Feature;

/**
 * The level that a feature is resolved for: a tenant, a site or a department.
 *
 * Pennant stores it as the path of its ids, like `tenant:acme|site:12|department:7`. The features of
 * every tenant are in the central database, and two tenants can have a site with the same id.
 */
final readonly class FeatureScope implements FeatureScopeSerializeable
{
    public function __construct(public string $tenant, public ?int $site = null, public ?int $department = null)
    {
        if ($department !== null && $site === null) {
            throw new InvalidArgumentException("The scope of the department [{$department}] needs its site.");
        }
    }

    /**
     * The level above this one. A tenant has none.
     */
    public function parent(): ?self
    {
        return match (true) {
            $this->department !== null => new self($this->tenant, $this->site),
            $this->site !== null       => new self($this->tenant),
            default                    => null,
        };
    }

    /**
     * The value of the feature in the level above, or the default one in a tenant.
     *
     * For the definition of a feature. Pennant runs it, and stores what it returns, only for a level
     * without a value: a later change of the parent does not reach the levels that have one.
     */
    public function inherited(string $feature, mixed $default = false): mixed
    {
        $parent = $this->parent();

        return $parent === null ? $default : Feature::for($parent)->value($feature);
    }

    public function featureScopeSerialize(): string
    {
        return implode('|', array_filter([
            "tenant:{$this->tenant}",
            $this->site === null ? null : "site:{$this->site}",
            $this->department === null ? null : "department:{$this->department}",
        ]));
    }
}
