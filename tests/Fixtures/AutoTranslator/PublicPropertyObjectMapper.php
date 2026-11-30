<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Fixtures\AutoTranslator;

use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * Copies the public properties of the DTO side (payload or output) between the DTO and the entity.
 */
final class PublicPropertyObjectMapper implements ObjectMapperInterface
{
    public function map(object $source, object|string|null $target = null): object
    {
        if (!is_object($target)) {
            throw new \LogicException('This test mapper needs a target instance.');
        }

        $accessor = PropertyAccess::createPropertyAccessor();
        $dto      = $source instanceof TranslatableArticle ? $target : $source;

        foreach (array_keys(get_object_vars($dto)) as $property) {
            $accessor->setValue($target, $property, $accessor->getValue($source, $property));
        }

        return $target;
    }
}
