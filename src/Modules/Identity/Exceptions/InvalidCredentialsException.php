<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Exceptions;

use DomainException;

final class InvalidCredentialsException extends DomainException
{
    public static function invalidEmailOrPassword(): self
    {
        return new self(__('storefront.auth.invalid_credentials'));
    }
}
