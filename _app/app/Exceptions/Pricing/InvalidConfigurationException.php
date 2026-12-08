<?php

declare(strict_types=1);

namespace App\Exceptions\Pricing;

use App\Data\Pricing\ConfigurationError;
use RuntimeException;

final class InvalidConfigurationException extends RuntimeException
{
    /**
     * @param  non-empty-list<ConfigurationError>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('The product configuration is not valid: '.$errors[0]->code->value);
    }

    /**
     * What staff or the customer reads: the translation of the first error (`store.configuration.*`).
     */
    public function userMessage(): string
    {
        return (string) __('store.configuration.'.$this->errors[0]->code->value, $this->errors[0]->parameters);
    }
}
