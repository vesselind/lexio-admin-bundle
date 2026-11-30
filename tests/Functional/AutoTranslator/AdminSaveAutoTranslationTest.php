<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Functional\AutoTranslator;

use Lexio\AdminBundle\Event\AdminLifecycle\AfterEntityPersisted;
use Lexio\AdminBundle\Event\AdminLifecycle\AfterEntityUpdated;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\TranslatableArticle;
use Lexio\AdminBundle\Utils\EntityChangedFields;

/**
 * Mirrors the admin create/update save flow (BaseCrudController::renderCreate/renderUpdate)
 * against a real ORM + Gedmo Translatable setup and a fake translation provider.
 */
final class AdminSaveAutoTranslationTest extends AutoTranslationTestCase
{
    public function test_creation_translates_every_populated_translatable_field(): void
    {
        $article = $this->create(title: 'Заглавие', body: 'Съдържание');

        self::assertCount(4, $this->provider->calls);
        self::assertSame([
            'en' => ['title' => '[en-US] Заглавие', 'body' => '[en-US] Съдържание'],
            'de' => ['title' => '[de-DE] Заглавие', 'body' => '[de-DE] Съдържание'],
        ], $this->translations($article));
    }

    public function test_updating_only_non_translatable_fields_makes_no_provider_calls(): void
    {
        $article = $this->create(title: 'Заглавие', body: 'Съдържание');
        $before  = $this->translations($article);
        $this->provider->calls = [];

        $this->update($article, self::DEFAULT_LOCALE, static fn (TranslatableArticle $a) => $a->setTags('php, symfony'));

        self::assertSame([], $this->provider->calls);
        self::assertSame($before, $this->translations($article));
    }

    public function test_saving_without_changes_makes_no_provider_calls(): void
    {
        $article = $this->create(title: 'Заглавие', body: 'Съдържание');
        $this->provider->calls = [];

        $this->update($article, self::DEFAULT_LOCALE, static fn (TranslatableArticle $a) => null);

        self::assertSame([], $this->provider->calls);
    }

    public function test_updating_one_translatable_field_translates_only_that_field_and_keeps_manual_translations(): void
    {
        $article = $this->create(title: 'Заглавие', body: 'Съдържание');
        $this->update($article, 'en', static fn (TranslatableArticle $a) => $a->setBody('Manually edited body'));
        $this->provider->calls = [];

        $this->update($article, self::DEFAULT_LOCALE, static fn (TranslatableArticle $a) => $a->setTitle('Ново заглавие'));

        self::assertSame([
            ['text' => 'Ново заглавие', 'from' => 'bg', 'to' => 'en-US'],
            ['text' => 'Ново заглавие', 'from' => 'bg', 'to' => 'de-DE'],
        ], $this->provider->calls);
        self::assertSame([
            'en' => ['title' => '[en-US] Ново заглавие', 'body' => 'Manually edited body'],
            'de' => ['title' => '[de-DE] Ново заглавие', 'body' => '[de-DE] Съдържание'],
        ], $this->translations($article));
    }

    public function test_clearing_a_translatable_field_never_sends_an_empty_value_and_keeps_existing_translations(): void
    {
        $article = $this->create(title: 'Заглавие', body: 'Съдържание');
        $before  = $this->translations($article);
        $this->provider->calls = [];

        $this->update($article, self::DEFAULT_LOCALE, static fn (TranslatableArticle $a) => $a->setBody(null));

        self::assertSame([], $this->provider->calls);
        self::assertSame($before, $this->translations($article));
    }

    public function test_editing_in_a_non_default_locale_makes_no_provider_calls(): void
    {
        $article = $this->create(title: 'Заглавие', body: 'Съдържание');
        $this->provider->calls = [];

        $this->update($article, 'en', static fn (TranslatableArticle $a) => $a->setTitle('English title'));

        self::assertSame([], $this->provider->calls);
        self::assertSame('English title', $this->translations($article)['en']['title']);
    }

    private function create(string $title, string $body): TranslatableArticle
    {
        $article = new TranslatableArticle();
        $article->setTranslatableLocale(self::DEFAULT_LOCALE);
        $article->setTitle($title);
        $article->setBody($body);

        $this->entityManager->persist($article);
        $this->entityManager->flush();
        $this->dispatcher->dispatch(new AfterEntityPersisted($article, self::DEFAULT_LOCALE));

        return $article;
    }

    /** @param callable(TranslatableArticle): mixed $edit */
    private function update(TranslatableArticle $article, string $locale, callable $edit): void
    {
        $article->setTranslatableLocale($locale);
        $this->entityManager->refresh($article);

        $edit($article);

        $changedFields = EntityChangedFields::resolve($this->entityManager, $article);
        $this->entityManager->flush();
        $this->dispatcher->dispatch(new AfterEntityUpdated($article, $locale, $changedFields));
    }
}
