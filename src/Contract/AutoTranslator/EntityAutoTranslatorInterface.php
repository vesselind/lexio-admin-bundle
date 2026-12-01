<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Contract\AutoTranslator;

interface EntityAutoTranslatorInterface
{
    public function translateField(object $entity, string $field, string $currentLocale): bool;

    /**
     * Translates Gedmo Translatable fields of the entity into every
     * configured locale (except the one currently being edited).
     * Empty source values are never sent; their existing translations are kept.
     *
     * @param list<string>|null $fields Restrict translation to these fields;
     *                                  null translates all translatable fields.
     */
    public function translateFields(object $entity, string $currentLocale, ?array $fields = null): void;
}

