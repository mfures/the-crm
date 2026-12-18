<?php

namespace App\Http\Resources;

use App\Models\Customer;
use App\Profile\ProfileSections;
use Illuminate\Http\Request;

/**
 * The customer plus the sections that modules add to the profile.
 */
class CustomerProfileResource extends CustomerResource
{
    public function __construct(Customer $customer, private ProfileSections $sections)
    {
        parent::__construct($customer);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            // The cast makes an empty list of sections {} in JSON instead of [].
            'modules' => (object) $this->sections->dataFor($this->resource),
        ];
    }
}
