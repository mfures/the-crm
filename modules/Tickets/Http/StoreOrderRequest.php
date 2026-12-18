<?php

namespace Modules\Tickets\Http;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Modules\Tickets\Models\Event;

class StoreOrderRequest extends FormRequest
{
    /**
     * "bail" stops before the exists query when the value is not an integer.
     *
     * @return array<string, list<string|Exists>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['bail', 'required', 'integer', Rule::exists(Customer::class, 'id')],
            'event_id' => ['bail', 'required', 'integer', Rule::exists(Event::class, 'id')],
            'quantity' => ['required', 'integer', 'between:1,10'],
        ];
    }
}
