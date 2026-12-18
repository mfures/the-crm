<?php

namespace App\Profile;

use App\Models\Customer;
use Illuminate\Container\Attributes\Tag;
use LogicException;

class ProfileSections
{
    /**
     * @param  iterable<ProfileSection>  $sections
     */
    public function __construct(
        #[Tag(ProfileSection::class)] private iterable $sections,
    ) {}

    /**
     * @return array<string, array<mixed>>
     */
    public function dataFor(Customer $customer): array
    {
        $owners = [];
        $data = [];

        foreach ($this->sections as $section) {
            $key = $section->key();

            // Without this check, the second section would silently replace the first.
            if (isset($owners[$key])) {
                throw new LogicException(sprintf(
                    'Profile section key "%s" is used by both %s and %s.',
                    $key, $owners[$key], $section::class,
                ));
            }

            $owners[$key] = $section::class;
            $data[$key] = $section->data($customer);
        }

        return $data;
    }
}
