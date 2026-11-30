<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Tests\Functional\AutoTranslator;

use Doctrine\Persistence\ManagerRegistry;
use Lexio\AdminBundle\AdminCore\Listing\EntitySortabilityPropertiesResolver;
use Lexio\AdminBundle\Event\AdminLifecycle\AdminLifecycleEvent;
use Lexio\AdminBundle\Event\AdminLifecycle\AfterEntityPersisted;
use Lexio\AdminBundle\Event\AdminLifecycle\AfterEntityUpdated;
use Lexio\AdminBundle\Event\AdminLifecycle\BeforeEntityPersisted;
use Lexio\AdminBundle\Event\AdminLifecycle\BeforeEntityUpdated;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\PublicPropertyObjectMapper;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\TranslatableArticle;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\TranslatableArticleApiController;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\TranslatableArticleOutput;
use Lexio\AdminBundle\Tests\Fixtures\AutoTranslator\TranslatableArticlePayload;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Covers BaseApiController::creationResponse/updateResponse: they dispatch the admin
 * lifecycle events, so the API triggers the same automatic translation as the admin.
 */
final class ApiSaveAutoTranslationTest extends AutoTranslationTestCase
{
    private TranslatableArticleApiController $controller;

    /** @var list<array{class-string<AdminLifecycleEvent>, ?list<string>}> */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([BeforeEntityPersisted::class, AfterEntityPersisted::class, BeforeEntityUpdated::class, AfterEntityUpdated::class] as $eventClass) {
            $this->dispatcher->addListener($eventClass, function (AdminLifecycleEvent $event): void {
                $this->events[] = [$event::class, $event instanceof AfterEntityUpdated ? $event->getChangedFields() : null];
            }, 100);
        }

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManager')->willReturn($this->entityManager);
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturn('/api/articles/1');

        $container = new Container();
        $container->set('doctrine', $registry);
        $container->set('router', $router);
        $container->set('event_dispatcher', $this->dispatcher);
        $container->set(ValidatorInterface::class, Validation::createValidator());
        $container->set(ObjectMapperInterface::class, new PublicPropertyObjectMapper());
        $container->set(LocaleSwitcher::class, new LocaleSwitcher(self::DEFAULT_LOCALE, []));

        $this->controller = new TranslatableArticleApiController(
            new EntitySortabilityPropertiesResolver($this->entityManager),
            self::DEFAULT_LOCALE,
            self::LOCALES,
        );
        $this->controller->setContainer($container);
    }

    public function test_creation_dispatches_persist_events_and_translates_all_fields(): void
    {
        $response = $this->createArticle('Заглавие', 'Съдържание');

        self::assertSame(201, $response->getStatusCode());
        self::assertSame([[BeforeEntityPersisted::class, null], [AfterEntityPersisted::class, null]], $this->events);
        self::assertCount(4, $this->provider->calls);
        self::assertSame(['title' => 'Заглавие', 'body' => 'Съдържание', 'tags' => null], $this->json($response));
    }

    public function test_update_dispatches_update_events_and_translates_only_changed_fields(): void
    {
        $this->createArticle('Заглавие', 'Съдържание');
        $this->events = [];
        $this->provider->calls = [];

        $response = $this->updateArticle(new TranslatableArticlePayload('Ново заглавие', 'Съдържание', 'php'));

        self::assertSame([[BeforeEntityUpdated::class, null], [AfterEntityUpdated::class, ['title', 'tags']]], $this->events);
        self::assertSame(['Ново заглавие', 'Ново заглавие'], array_column($this->provider->calls, 'text'));
        self::assertSame(['title' => 'Ново заглавие', 'body' => 'Съдържание', 'tags' => 'php'], $this->json($response));
    }

    public function test_update_without_translatable_changes_makes_no_provider_calls(): void
    {
        $this->createArticle('Заглавие', 'Съдържание');
        $this->provider->calls = [];

        $this->updateArticle(new TranslatableArticlePayload('Заглавие', 'Съдържание', 'php'));

        self::assertSame([], $this->provider->calls);
    }

    private function createArticle(string $title, string $body): JsonResponse
    {
        return $this->controller->creationResponse(
            new TranslatableArticle(),
            new TranslatableArticlePayload($title, $body),
            new TranslatableArticleOutput(),
            'api_article_show',
            'id',
        );
    }

    private function updateArticle(TranslatableArticlePayload $payload): JsonResponse
    {
        $this->entityManager->clear();
        $article = $this->entityManager->getRepository(TranslatableArticle::class)->findOneBy([]);
        self::assertInstanceOf(TranslatableArticle::class, $article);

        return $this->controller->updateResponse($article, $payload, new TranslatableArticleOutput());
    }

    /** @return array<string, mixed> */
    private function json(JsonResponse $response): array
    {
        $data = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
