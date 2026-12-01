<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Event\AdminLifecycle;

/** Dispatched immediately after an existing entity is updated (flushed). */
final class AfterEntityUpdated extends AdminLifecycleEvent
{
    /**
     * @param list<string>|null $changedFields Fields changed by the update; null when unknown.
     */
    public function __construct(
        object $entity,
        string $locale,
        private readonly ?array $changedFields = null,
    ) {
        parent::__construct($entity, $locale);
    }

    /** @return list<string>|null Fields changed by the update; null when unknown. */
    public function getChangedFields(): ?array
    {
        return $this->changedFields;
    }
}
