<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Fixtures\AutoTranslator;

use Lexio\AdminBundle\Controller\Api\BaseApiController;

final class TranslatableArticleApiController extends BaseApiController
{
    public function getEntityFqcn(): string
    {
        return TranslatableArticle::class;
    }
}
