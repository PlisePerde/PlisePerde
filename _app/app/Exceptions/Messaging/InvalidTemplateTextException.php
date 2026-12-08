<?php

declare(strict_types=1);

namespace App\Exceptions\Messaging;

use RuntimeException;

/**
 * The text staff wrote for an e-mail template cannot be saved (CK-028): the template takes no extra text, the text is too long,
 * or it names a variable the template does not have.
 */
final class InvalidTemplateTextException extends RuntimeException
{
    /**
     * @param  list<string>  $variables  the variables that are not allowed
     */
    private function __construct(string $message, public readonly string $reason, public readonly array $variables = [])
    {
        parent::__construct($message);
    }

    public static function notEditable(string $key): self
    {
        return new self('Template '.$key.' takes no staff text.', 'not_editable');
    }

    public static function tooLong(int $limit): self
    {
        return new self('The text is longer than '.$limit.' characters.', 'too_long');
    }

    /**
     * @param  list<string>  $variables
     */
    public static function unknownVariables(array $variables): self
    {
        return new self('Unknown variables: '.implode(', ', $variables), 'unknown_variables', $variables);
    }
}
