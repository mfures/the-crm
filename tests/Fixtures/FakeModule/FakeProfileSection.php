<?php

namespace Tests\Fixtures\FakeModule;

use App\Models\Customer;
use App\Profile\ProfileSection;

class FakeProfileSection implements ProfileSection
{
    public function key(): string
    {
        return 'fake';
    }

    public function data(Customer $customer): array
    {
        return ['customer_id' => $customer->id];
    }
}
