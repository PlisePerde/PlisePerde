<?php

declare(strict_types=1);

namespace App\Exceptions\Customers;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class AddressException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'address';

    public static function districtOutsideProvince(): self
    {
        return self::because('district_outside_province', 'The district does not belong to the selected province.');
    }

    public static function notOwned(): self
    {
        return self::because('not_owned', 'The address does not belong to this user.');
    }

    public static function limitReached(int $limit): self
    {
        return self::because('limit_reached', 'The address book is full (SCU-01).', ['max' => $limit]);
    }

    public static function countryNotSold(): self
    {
        return self::because('country_not_sold', 'The shop does not sell to this country (MUS-76).');
    }

    public static function foreignPlaceIncomplete(): self
    {
        return self::because('foreign_place_incomplete', 'A foreign address needs a city, a postal code in the country format and, where required, a region (MUS-76).');
    }

    public static function nationalIdInvalid(): self
    {
        return self::because('national_id_invalid', 'The T.C. identity number is not 11 digits that pass the check-digit rule (CK-006).');
    }
}
