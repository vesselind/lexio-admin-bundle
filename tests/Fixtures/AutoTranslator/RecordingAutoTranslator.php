<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Fixtures\AutoTranslator;

use Lexio\AdminBundle\Contract\AutoTranslator\AutoTranslatorInterface;

/** Fake translation provider that records every call instead of reaching an external API. */
final class RecordingAutoTranslator implements AutoTranslatorInterface
{
    /** @var list<array{text: string, from: string, to: string}> */
    public array $calls = [];

    public function isActivated(): bool
    {
        return true;
    }

    public function translate(string $text, string $fromLocale, string $toLocale): string
    {
        $this->calls[] = ['text' => $text, 'from' => $fromLocale, 'to' => $toLocale];

        return sprintf('[%s] %s', $toLocale, $text);
    }
}
