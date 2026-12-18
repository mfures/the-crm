<?php

namespace App\Profile;

use App\Models\Customer;

/**
 * A part of the customer profile that a module provides.
 *
 * A module registers its section in its service provider:
 *
 *     $this->app->tag(MySection::class, ProfileSection::class);
 */
interface ProfileSection
{
    /**
     * The unique name of this section under "modules" in the profile response.
     */
    public function key(): string;

    /**
     * @return array<mixed>
     */
    public function data(Customer $customer): array;
}
