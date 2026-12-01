<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Fixtures\AutoTranslator;

use Lexio\AdminBundle\Api\Payload\LocaleAwareTrait;
use Lexio\AdminBundle\Contract\Api\ApiPayloadInterface;

final class TranslatableArticlePayload implements ApiPayloadInterface
{
    use LocaleAwareTrait;

    public function __construct(
        public ?string $title = null,
        public ?string $body = null,
        public ?string $tags = null,
    ) {
    }
}
