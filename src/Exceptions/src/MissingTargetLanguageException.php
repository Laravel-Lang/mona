<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use InvalidArgumentException;

final class MissingTargetLanguageException extends InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct('A target language is required.');
    }
}
