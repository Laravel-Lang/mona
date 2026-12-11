<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use UnexpectedValueException;

final class EmptyTranslationResponseException extends UnexpectedValueException
{
    public function __construct()
    {
        parent::__construct('The AI provider returned no translated text.');
    }
}
