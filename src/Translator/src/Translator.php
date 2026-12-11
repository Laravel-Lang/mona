<?php

declare(strict_types=1);

namespace LaravelLang\Translator;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

use InvalidArgumentException;
use LaravelLang\LocaleList\Locale;
use LaravelLang\LocaleNames\LocaleData;
use UnexpectedValueException;

use function is_string;
use function json_encode;
use function trim;

class Translator
{
    public function translate(string $text, Locale|LocaleData|string $language): string
    {
        $language = match (true) {
            $language instanceof Locale     => $language->value,
            $language instanceof LocaleData => $language->code,
            default                         => $language,
        };

        if (trim($language) === '') {
            throw new InvalidArgumentException('A target language is required.');
        }

        if (trim($text) === '') {
            return $text;
        }

        $prompt      = json_encode(['language' => $language, 'text' => $text], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $response    = (new TranslationAgent)->prompt($prompt);
        $translation = $response['translation'] ?? null;

        if (! is_string($translation) || trim($translation) === '') {
            throw new UnexpectedValueException('The AI provider returned no translated text.');
        }

        return $translation;
    }
}
