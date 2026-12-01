<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Utils;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Lists the mapped fields of a managed entity whose values differ from the
 * originally loaded data. Must be called before flush(), which resets that data.
 * Unlike UnitOfWork::computeChangeSets(), it leaves the UnitOfWork untouched.
 *
 * @internal
 */
final class EntityChangedFields
{
    /** @return list<string> */
    public static function resolve(EntityManagerInterface $entityManager, object $entity): array
    {
        $metadata     = $entityManager->getClassMetadata($entity::class);
        $originalData = $entityManager->getUnitOfWork()->getOriginalEntityData($entity);

        return array_values(array_filter(
            $metadata->getFieldNames(),
            static fn (string $field): bool => !array_key_exists($field, $originalData)
                || $metadata->getFieldValue($entity, $field) !== $originalData[$field],
        ));
    }
}
