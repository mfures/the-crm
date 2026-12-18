<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A person in the CRM. Customers do not log in; employees are the User model.
 */
#[Fillable(['name', 'email', 'phone'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @param  Builder<Customer>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null) {
            return;
        }

        // In LIKE, % and _ are wildcards and \ is the escape character. Escape all three
        // so they match as normal characters.
        $pattern = '%'.addcslashes($term, '\\%_').'%';

        $query->whereAny(['name', 'email', 'phone'], 'like', $pattern);
    }
}
