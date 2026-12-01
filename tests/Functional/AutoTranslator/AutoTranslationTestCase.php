<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Functional\AutoTranslator;

use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Gedmo\Mapping\Driver\AttributeReader;
use Gedmo\Translatable\Entity\Repository\TranslationRepository;
use Gedmo\Translatable\Entity\Translation;
use Gedmo\Translatable\TranslatableListener;
use Lexio\AdminBundle\EventSubscriber\AdminLifecycleSubscriber;
use Lexio\AdminBundle\Service\AutoTranslator\EntityAutoTranslator;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\RecordingAutoTranslator;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\TranslatableArticle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Real ORM + Gedmo Translatable (SQLite in memory) wired to the admin lifecycle
 * subscriber, the entity auto translator and a fake translation provider.
 */
abstract class AutoTranslationTestCase extends TestCase
{
    protected const DEFAULT_LOCALE = 'bg';
    protected const LOCALES        = ['bg', 'en', 'de'];

    protected EntityManager $entityManager;
    protected RecordingAutoTranslator $provider;
    protected EventDispatcher $dispatcher;

    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfig(
            [__DIR__ . '/../../Fixtures/AutoTranslator', dirname(__DIR__, 3) . '/vendor/gedmo/doctrine-extensions/src/Translatable/Entity'],
            isDevMode: true,
        );
        $config->enableNativeLazyObjects(true);

        $translatableListener = new TranslatableListener();
        $translatableListener->setAnnotationReader(new AttributeReader());
        $translatableListener->setDefaultLocale(self::DEFAULT_LOCALE);
        $translatableListener->setTranslatableLocale(self::DEFAULT_LOCALE);
        $translatableListener->setTranslationFallback(false);

        $eventManager = new EventManager();
        $eventManager->addEventSubscriber($translatableListener);

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $this->entityManager = new EntityManager($connection, $config, $eventManager);

        (new SchemaTool($this->entityManager))->createSchema(
            $this->entityManager->getMetadataFactory()->getAllMetadata(),
        );

        $this->provider   = new RecordingAutoTranslator();
        $this->dispatcher = new EventDispatcher();
        $this->dispatcher->addSubscriber(new AdminLifecycleSubscriber(new EntityAutoTranslator(
            $this->entityManager,
            $this->provider,
            self::DEFAULT_LOCALE,
            self::LOCALES,
        )));
    }

    /** @return array<string, array<string, string>> */
    protected function translations(TranslatableArticle $article): array
    {
        /** @var TranslationRepository $repository */
        $repository   = $this->entityManager->getRepository(Translation::class);
        $translations = $repository->findTranslations($article);
        krsort($translations);

        return array_map(static function (array $fields): array {
            krsort($fields);

            return $fields;
        }, $translations);
    }
}
