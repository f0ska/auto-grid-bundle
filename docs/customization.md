[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | **Customization** | [Migration to 3.0](./migration.md)

# Customization

| You want to | Use |
| :--- | :--- |
| Change titles, fields, permissions or scope at runtime | [`CustomizeEvent`](#change-a-grid-at-runtime) |
| Decide about actions of a single record | [A voter](#rules-for-single-records) |
| Compute a value for display | [A view service](#view-services) |
| Filter in your own way | [A filter condition](#filter-conditions) |
| Search in your own way, for example with a search engine | [A search service](#search-services) |
| Change records before they are saved, react to actions | [Events](#events) |
| Work on selected rows | [A mass action](#mass-actions) |
| Export records | [An export](#exports) |
| Add an action with its own page | [A custom action](#custom-actions) |
| Keep a value of your own in the URL | [An action parameter](#action-parameters) |
| Change the HTML | [Templates](./templates.md) |

## How Extensions Are Registered

An extension is a service. In an application with the default service configuration of Symfony (`autoconfigure: true`), implementing the interface is enough. Otherwise add the tag:

| Extension | Interface in `F0ska\AutoGridBundle\` | Tag |
| :--- | :--- | :--- |
| Filter condition | `Query\Filter\FilterConditionInterface` | `autogrid.filter_condition` |
| Search service | `Query\Search\SearchInterface` | `autogrid.search_service` |
| View service | `View\ViewServiceInterface` | `autogrid.view_service` |
| Action | `Action\ActionInterface` | `autogrid.action` |
| Action parameter | `Request\ActionParameterInterface` | `autogrid.action.parameter` |

Attributes name a condition, a search service or a view service by its class. An action and an action parameter need a code. Set it with `#[AsTaggedItem]`:

```php
#[AsTaggedItem(index: 'publish')]
```

or with the attribute `key` of the tag:

```yaml
# config/services.yaml
services:
    App\AutoGrid\PublishAction:
        autowire: true
        tags:
            - { name: autogrid.action, key: publish }
```

Do not use the code of a bundled action or parameter, such as `view` or `filter`: the bundled one would win.

## The Grid Context

Every extension receives a `GridContext`. It describes one grid in one request and cannot be changed; methods named `with...` return a changed copy.

| Property | Content |
| :--- | :--- |
| `id` | Grid id |
| `action` | Code of the action that runs |
| `fields` | Field definitions by name, in the order of display |
| `title` | Title |
| `state` | Values of the request: `$grid->state->get('filter')`, `has()`; also `id`, `page`, `limit`, `order`, `search` and your own parameters |
| `scope` | `expression`, `parameters` and `context` of the factory |
| `customization` | Data that the controller passed for extensions |
| `initialParameters`, `mode`, `route` | Other arguments of the factory and the current route |
| `definition` | Everything that attributes and configuration say about the entity |
| `message` | Message of an error page |

A `FieldDefinition` has among others `name`, `label`, `property`, `formType`, `formOptions`, `filter`, `sortable`, `permissions`, `viewTemplate`, `viewService`, `format`, `truncate`, and `customization` for data of your own.

## Change a Grid at Runtime

`CustomizeEvent` is dispatched for every grid before its action runs. Listen to the grid that you want to change by its id:

```php
namespace App\EventListener;

use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: CustomizeEvent::EVENT_NAME . '.articles')]
final class CustomizeArticles
{
    public function __invoke(CustomizeEvent $event): void
    {
        $grid = $event->getGrid();
        $title = $grid->fields['title'];

        $grid = $grid->withDefinition(
            title: 'Articles of this week',
            permissions: [...$grid->definition->permissions, new Permission('create', allow: false)]
        );
        $grid = $grid->with(definition: $grid->definition->withField($title->with(label: 'Headline')));

        $event->setGrid($grid);
    }
}
```

- `withDefinition()` takes the names of the constructor arguments of `EntityDefinition`: `title`, `fields`, `permissions`, `rowActionPermissions`, `search`, `advancedFilter`, `fieldsets`, `massActions`, `exportActions`, `buttons`, `routes`, `formTypes`, `formThemes`, `pageLimits`, `defaultOrder`, `redirectOnSubmit`, `hasCustomAction`, `htmlClasses` and `templates`.
- `with()` of a field takes the names of the constructor arguments of `FieldDefinition`.
- A list of `fields` sets the columns and their order.
- A change concerns only this grid and this request.
- No other event can change the grid.

**A fixed restriction of the records belongs in the arguments of the factory.** The event carries the requested action, so a listener can restrict the data for the action `grid` alone. That restriction does not apply to exports, filter forms, association search and mass actions, and the user could reach the other records there. Pass such a restriction as [`context`](./optional-factory-arguments.md#context) or [`queryExpression`](./optional-factory-arguments.md#queryexpression-and-queryparameters), or set it in the listener without looking at the action:

```php
use Doctrine\ORM\Query\Parameter;
use F0ska\AutoGridBundle\Grid\GridScope;

$event->setGrid($grid->with(scope: new GridScope(
    'article.status = :status',
    [new Parameter('status', 'published')],
    $grid->scope->context
)));
```

### In the Controller

A controller can also change the finished result of one page before it is rendered:

```php
$grid = $factory->create(Article::class, gridId: 'articles');
if ($grid->getResponse() !== null) {
    return $grid->getResponse();
}
$grid->setContext($grid->getContext() + ['hint' => 'Drafts are visible only to editors.']);
$grid->setTemplate('admin/article/grid_with_hint.html.twig');
```

```twig
{# templates/admin/article/grid_with_hint.html.twig #}
{% extends view.theme ~ '/action/grid.html.twig' %}

{% block autogrid_before %}<p>{{ hint }}</p>{% endblock %}
```

`getContext()` has the [variables](./templates.md#variables) of the template.

## Rules for Single Records

Use a [voter](https://symfony.com/doc/current/security/voters.html) when an action depends on the record:

```php
#[RowActionPermission(ArticleVoter::CHANGE, actions: ['edit', 'delete', 'publish'])]
class Article
{
    // ...
}
```

```php
namespace App\Security;

use App\Entity\Article;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ArticleVoter extends Voter
{
    public const string CHANGE = 'article.change';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::CHANGE && $subject instanceof Article;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return $subject->getStatus() === 'draft';
    }
}
```

- The rule hides the button and blocks a direct request. A mass action receives only the records that the rules for `mass` and for its code allow.
- The rule is added to `#[Permission]`: both must allow the action.
- A rule whose attribute no voter knows is an error.

With `withContext: true` the subject is a `F0ska\AutoGridBundle\Access\RowAction` instead of the record. It has `action`, `entity` and `grid`:

```php
protected function supports(string $attribute, mixed $subject): bool
{
    return $attribute === self::CHANGE
        && $subject instanceof RowAction
        && $subject->entity instanceof Article;
}
```

## View Services

A view service prepares the variables for the template of a value. The standard templates show `value`.

```php
namespace App\AutoGrid;

use App\Entity\Article;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\View\ViewServiceInterface;

final class ReadingTimeViewService implements ViewServiceInterface
{
    public function prepare(object $entity, FieldDefinition $field, GridContext $grid): array
    {
        assert($entity instanceof Article);
        $minutes = ceil(str_word_count((string) $entity->getContent()) / 200);

        return ['value' => sprintf('%d min', $minutes)];
    }
}
```

```php
#[VirtualColumn]
#[ViewService(ReadingTimeViewService::class)]
public ?string $readingTime = null;
```

- Return any other variables for a [template of your own](./templates.md#template-of-a-value).
- On an association without `#[ViewTemplate]`, return `labels`, a list of texts, because the template of associations shows them.
- The service runs once per row, so load data that needs a query in a listener of [`GridEvent`](#events).
- The bundled services are `DefaultViewService`, `ChoiceViewService` and `BinaryViewService` in `F0ska\AutoGridBundle\View\`.

## Filter Conditions

A filter condition returns a DQL condition for the value that the user chose:

```php
namespace App\AutoGrid;

use DateTimeImmutable;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Filter\FilterConditionInterface;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;

final class PublicationCondition implements FilterConditionInterface
{
    public const array CHOICES = ['Never' => 'never', 'Planned' => 'planned', 'Online' => 'online'];

    public function buildExpression(
        RecordQueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed {
        return match ($value) {
            'never' => "$path IS NULL",
            'planned' => "$path > " . $builder->bind(new DateTimeImmutable()),
            'online' => "$path <= " . $builder->bind(new DateTimeImmutable()),
            default => null,
        };
    }
}
```

```php
#[Filterable(
    condition: PublicationCondition::class,
    formType: ChoiceType::class,
    formOptions: ['choices' => PublicationCondition::CHOICES]
)]
private ?DateTimeImmutable $publishedAt = null;
```

- `$path` is the DQL path of the field, such as `article.publishedAt`.
- `$value` comes from the URL. It is a text, or an array if the form type is `CollectionType` or has the option `multiple`. A changed address can also contain a text instead of an array, an array without some of its keys, or a value that is not among the choices, so check it.
- `null` restricts nothing.
- The condition is called once more for each of the `additionalFields`.

### The Query Builder

`RecordQueryBuilder` is the `QueryBuilder` of Doctrine with a few more methods, for conditions and search services:

| Method | Result |
| :--- | :--- |
| `resolvePath('author.email')` | DQL path of a field; joins the associations of the path |
| `bind($value)` | Adds a parameter and returns its placeholder |
| `bind($value, $path)` | The same for a comparison with an identifier or an association; accepts entities and identifiers |
| `like($path, $text)` | Condition that finds the text anywhere; `%` and `_` have no special meaning. `fromStart: true` finds it at the start |
| `resolveIdentifierPath($path)` | Path of the identifier of an associated record |
| `createAlias()` | Alias or parameter name that is unique in the query |

- The builder selects the entity of the grid. Read its alias from `getRootAliases()`; it is not always the documented one.
- Use the methods above for aliases and parameters. A name that is used twice in the query is an error.
- You can add joins. The bundle then uses a subquery, so rows are neither repeated nor lost.
- The method can be called several times for one request, so change nothing but the builder.
- `groupBy()` and `having()` without a join are an error; use them in a subquery of your own.

## Search Services

A search service restricts the records to those that match a term. This one asks a search engine and keeps its order:

```php
namespace App\AutoGrid;

use App\Search\ArticleIndex;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;

final class ArticleSearch implements SearchInterface
{
    public function __construct(private readonly ArticleIndex $index)
    {
    }

    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        // Identifiers of the matching articles, the best match first.
        $ids = $this->index->findIds($term);
        if ($ids === []) {
            $builder->andWhere('1 = 0');

            return;
        }

        $path = $builder->resolvePath('id');
        $placeholder = $builder->bind($ids);
        $builder
            ->andWhere(sprintf('%s IN (%s)', $path, $placeholder))
            ->orderBy(sprintf('FIELD(%s, %s)', $path, $placeholder));
    }
}
```

```php
#[Searchable(fields: ['title', 'content'], service: ArticleSearch::class, minLength: 3)]
class Article
{
    // ...
}
```

`ArticleIndex` stands for the client of your search engine. `FIELD()` is a function of MySQL and MariaDB that DQL does not know. Register it, for example with the class of [beberlei/doctrineextensions](https://github.com/beberlei/DoctrineExtensions):

```yaml
# config/packages/doctrine.yaml
doctrine:
    orm:
        dql:
            string_functions:
                field: DoctrineExtensions\Query\Mysql\Field
```

- The order of a search service comes before the order of the grid. It can use fields of the entity and paths of to-one associations from `resolvePath()`, but not the alias of a join of your own.
- `$fields` are the names in `#[Searchable]` that the user may see and has chosen.
- The scope, the filters and the page are still applied by the grid.

A service without a search engine combines conditions:

```php
namespace App\AutoGrid;

use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;

final class AuthorSearch implements SearchInterface
{
    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        $builder->andWhere($builder->expr()->orX(
            $builder->like($builder->resolvePath('name'), $term, fromStart: true),
            $builder->like($builder->resolvePath('email'), $term, fromStart: true)
        ));
    }
}
```

The same interface serves [`#[AssociationSearch]`](./fields.md#association-search). There the builder selects the associated entity, and `$fields` has the field of the attribute.

## Events

All event classes are in `F0ska\AutoGridBundle\Event\` and have `getGrid()`, which returns the [`GridContext`](#the-grid-context).

| Event name | Constant | Dispatched | Content |
| :--- | :--- | :--- | :--- |
| `f0ska.autogrid.customize` | `CustomizeEvent::EVENT_NAME` | Before the action of any grid | `setGrid()` |
| `f0ska.autogrid.entity.grid` | `GridEvent::EVENT_NAME` | When the records of a list are loaded | `getEntities()`, `getCount()` |
| `f0ska.autogrid.entity.view` | `EntityEvent::VIEW_EVENT_NAME` | When a record is loaded for its page | `getEntity()` |
| `f0ska.autogrid.entity.create` | `EntityEvent::CREATE_EVENT_NAME` | When a new record is prepared for its form | `getEntity()` |
| `f0ska.autogrid.entity.edit` | `EntityEvent::EDIT_EVENT_NAME` | When a record is loaded for its form | `getEntity()` |
| `f0ska.autogrid.entity.save` | `SaveEvent::EVENT_NAME` | After the form is valid, before the record is saved | `getEntity()`, `getForm()` |
| `f0ska.autogrid.entity.delete` | `DeleteEvent::EVENT_NAME` | Before a record is deleted | `getEntity()` |
| `f0ska.autogrid.mass_action` | `MassEvent::EVENT_NAME` | When a mass action is submitted | `getCode()`, `getIds()`, `setRedirectUrl()` |
| `f0ska.autogrid.export_action` | `ExportEvent::EVENT_NAME` | When an export is submitted | `getCode()`, `getQueryBuilder()`, `setRedirectUrl()` |
| `f0ska.autogrid.error.show` | `ErrorEvent::EVENT_NAME` | Before the error page | `getGrid()->message` |

Every event is also dispatched with the grid id at the end of its name, such as `f0ska.autogrid.entity.save.articles`. `MassEvent` and `ExportEvent` are dispatched with the code of the action as well, such as `f0ska.autogrid.mass_action.publish`. Both endings share one place in the name, so do not give a grid an id that is also the code of a mass action or an export: its listener would then run for every such action of that grid.

```php
namespace App\EventListener;

use App\Entity\Article;
use DateTimeImmutable;
use F0ska\AutoGridBundle\Event\GridEvent;
use F0ska\AutoGridBundle\Event\SaveEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class ArticleListener
{
    #[AsEventListener(event: SaveEvent::EVENT_NAME . '.articles')]
    public function setPublicationDate(SaveEvent $event): void
    {
        $article = $event->getEntity();
        if ($article instanceof Article && $article->getStatus() === 'published') {
            $article->setPublishedAt($article->getPublishedAt() ?? new DateTimeImmutable());
        }
    }

    #[AsEventListener(event: GridEvent::EVENT_NAME . '.articles')]
    public function setReadingTimes(GridEvent $event): void
    {
        /** @var Article $article */
        foreach ($event->getEntities() as $article) {
            $article->readingTime = str_word_count((string) $article->getContent()) > 1000 ? 'long' : 'short';
        }
    }
}
```

### Show a Message Instead of the Grid

Throw a `GridUserMessageException` from a listener, an action, a filter condition, a search service, an action parameter or a voter. The grid shows its error page with the message:

```php
use F0ska\AutoGridBundle\Exception\GridUserMessageException;

throw new GridUserMessageException('The archive is closed today.');
```

Any other exception that extends `F0ska\AutoGridBundle\Exception\GridException` is shown in the same way. All other exceptions are errors of the application.

The error page is a part of your page, so the HTTP status stays 200, also for a missing record or a refused action.

### Refused Deletion

If the database refuses to delete a record because a foreign key of another record refers to it, the grid shows its error page with a translated message, and all records stay unchanged. `DeleteEvent` was dispatched before that. Doctrine has closed the entity manager then, so an `ErrorEvent` listener and the rest of the controller can read records in this request, but cannot save any.

## Mass Actions

```php
#[MassAction('Publish', code: 'publish')]
#[RowActionPermission(ArticleVoter::CHANGE, actions: ['publish'])]
class Article
{
    // ...
}
```

```php
namespace App\EventListener;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Event\MassEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: MassEvent::EVENT_NAME . '.publish')]
final class PublishArticles
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(MassEvent $event): void
    {
        foreach ($this->entityManager->getRepository(Article::class)->findBy(['id' => $event->getIds()]) as $article) {
            $article->setStatus('published');
        }
        $this->entityManager->flush();
    }
}
```

`getIds()` has only records inside the scope for which the rules for `mass` and for the code allow the action. Other selected rows are skipped. After the event the browser returns to the list, or to the address of `setRedirectUrl()`.

## Exports

```php
#[ExportAction('Export this view', code: 'articles_csv')]
class Article
{
    // ...
}
```

The event has a query for the records: those of the current filter and search in the current order, on all pages. With `full: true` in the attribute it has all records of the scope. The listener writes a file and sends the browser to it:

```php
namespace App\EventListener;

use App\Entity\Article;
use F0ska\AutoGridBundle\Event\ExportEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener(event: ExportEvent::EVENT_NAME . '.articles_csv')]
final class ExportArticles
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function __invoke(ExportEvent $event): void
    {
        $file = 'articles-' . bin2hex(random_bytes(16)) . '.csv';
        $csv = fopen(sys_get_temp_dir() . '/' . $file, 'w');
        fputcsv($csv, ['Title', 'Author', 'Status'], escape: '');
        /** @var Article $article */
        foreach ($event->getQueryBuilder()->getQuery()->toIterable() as $article) {
            fputcsv($csv, [$article->getTitle(), $article->getAuthor()?->getName(), $article->getStatus()], escape: '');
        }
        fclose($csv);

        $event->setRedirectUrl($this->urlGenerator->generate('admin_articles_export', ['file' => $file]));
    }
}
```

```php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleExportController extends AbstractController
{
    #[Route('/admin/articles/export/{file<articles-\w+\.csv>}', name: 'admin_articles_export')]
    public function __invoke(string $file): Response
    {
        $path = sys_get_temp_dir() . '/' . $file;
        if (!is_file($path)) {
            throw $this->createNotFoundException();
        }

        return $this->file($path, 'articles.csv')->deleteFileAfterSend();
    }
}
```

`file()` needs the package `symfony/mime` to find the type of the file: `composer require symfony/mime`.

The query selects the entities of the grid and what its order needs. Extend it with `addSelect()`; `select()` would remove what the order needs. `toIterable()` cannot be used if you select a to-many association. Without `setRedirectUrl()` the browser returns to the list, which suits an export that a queue creates later.

## Custom Actions

An action with a page of its own. Extend `AbstractEntityAction` if it works on one record:

```php
namespace App\AutoGrid;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Action\AbstractEntityAction;
use F0ska\AutoGridBundle\Action\ActionTemplate;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

#[AsTaggedItem(index: 'publish')]
final class PublishAction extends AbstractEntityAction
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): Response|ActionTemplate
    {
        $article = $this->loadEntity($grid);
        assert($article instanceof Article);

        $form = $this->formFactory
            ->createBuilder(options: ['action' => $this->urlGenerator->generate($grid, 'publish')])
            ->add('publishedAt', DateTimeType::class, ['input' => 'datetime_immutable'])
            ->getForm()
            ->handleRequest($this->requestStack->getCurrentRequest());

        if (!$form->isSubmitted() || !$form->isValid()) {
            return new ActionTemplate('admin/article/publish.html.twig', [
                'entity' => $article,
                'form' => $form->createView(),
            ]);
        }

        $article->setPublishedAt($form->get('publishedAt')->getData());
        $article->setStatus('published');
        $this->entityManager->flush();

        return new RedirectResponse($this->urlGenerator->generate($grid, 'grid'));
    }
}
```

```twig
{# templates/admin/article/publish.html.twig #}
{% extends ag_template('base') %}

{% block autogrid %}
    <h3>Publish {{ entity.title }}</h3>
    {{ form_start(form) }}
        {{ form_widget(form) }}
        <button class="btn btn-primary" type="submit">Publish</button>
        <a class="btn btn-link" href="{{ ag_url(grid, 'grid') }}">Cancel</a>
    {{ form_end(form) }}
{% endblock %}
```

The button in each row is a block of the row template:

```php
#[Template(TemplateArea::GRID_COLUMN_VALUE_ACTION, 'admin/article/row_actions.html.twig')]
class Article
{
    // ...
}
```

```twig
{# templates/admin/article/row_actions.html.twig #}
{% extends view.theme ~ '/grid/column_value_action.html.twig' %}

{% block autogrid_grid_row_custom_action %}
    {% if ag_granted(grid, 'publish', entity) %}
        <a class="btn btn-sm btn-primary" href="{{ ag_url(grid, 'publish', {id: ag_id(grid, entity)}) }}">Publish</a>
    {% endif %}
{% endblock %}
```

- `loadEntity()` loads the record of the request inside the scope of the grid and checks the rules for the action. A record that the user may not use becomes an error page. If you load a record in another way, such as with a repository, your action must make these checks itself.
- `#[Permission('publish', role: 'ROLE_EDITOR')]` works as for a bundled action.
- `execute()` returns a `Response`, or an `ActionTemplate` with the path of a template or an [area](./templates.md#areas) such as `action.form`. The template receives `grid`, `view` and your variables.
- An action that does not work on one record extends `AbstractAction`.
- `GridUrlGenerator::generate($grid, $action, $parameters)` does the same as `ag_url()` in Twig.
- Add [`#[HasCustomAction]`](./attributes.md) if the grid has no other row buttons.
- A button can also lead to a route of your application, see [`#[ActionRoute]`](./attributes.md): `ag_granted()` and `ag_url()` work with its code without an action class.

### An Action Without a Page

A link must not change data, because browsers and Turbo can open it in advance. A button that acts at once is a form with a CSRF token in the same block of the row template:

```twig
{% if ag_granted(grid, 'unpublish', entity) %}
    <form class="d-inline" method="post" action="{{ ag_url(grid, 'unpublish', {id: ag_id(grid, entity)}) }}" data-turbo="false">
        <input type="hidden" name="_token" value="{{ csrf_token('unpublish-article') }}">
        <button class="btn btn-sm btn-outline-secondary" type="submit">Unpublish</button>
    </form>
{% endif %}
```

The action accepts only this form:

```php
namespace App\AutoGrid;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Action\AbstractEntityAction;
use F0ska\AutoGridBundle\Exception\GridUserMessageException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[AsTaggedItem(index: 'unpublish')]
final class UnpublishAction extends AbstractEntityAction
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $article = $this->loadEntity($grid);
        assert($article instanceof Article);

        $request = $this->requestStack->getCurrentRequest();
        $token = new CsrfToken('unpublish-article', $request?->request->getString('_token'));
        if (!$request?->isMethod('POST') || !$this->csrfTokenManager->isTokenValid($token)) {
            throw new GridUserMessageException('Please use the button in the list.');
        }

        $article->setStatus('draft');
        $this->entityManager->flush();

        return new RedirectResponse($this->urlGenerator->generate($grid, 'grid'));
    }
}
```

`data-turbo="false"` lets the browser send the form without Turbo, as the forms of the bundle do.

## Action Parameters

An action parameter keeps a value of your own in the URLs of the grid, beside the filter and the page:

```php
namespace App\AutoGrid;

use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\ActionParameterInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: 'density')]
final class DensityParameter implements ActionParameterInterface
{
    public function normalize(mixed $value, GridContext $grid): ?string
    {
        if ($value === null || $value === 'normal') {
            return null;
        }

        return $value === 'compact' ? $value : throw new InvalidGridParameterException('Unknown density');
    }
}
```

```twig
<a href="{{ ag_url(grid, 'grid', {density: 'compact'}) }}">Compact</a>
<a href="{{ ag_url(grid, 'grid', {density: null}) }}">Normal</a>
```

Read it with `$grid->state->get('density')` or `grid.state.get('density')`.

---

[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | **Customization** | [Migration to 3.0](./migration.md)
