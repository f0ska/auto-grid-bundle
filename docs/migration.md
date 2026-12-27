[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | **Migration to 3.0**

# Migration to 3.0

Version 3.0 has a new structure. Entities with attributes, `AutoGridFactory::create()`, configuration keys, event names, tag names, URL parameters and the blocks of the templates stay the same, except for the changes on this page. Extensions, such as custom actions and conditions, need small changes.

1.  [Check the requirements](#requirements)
2.  [Adapt the theme](#themes)
3.  [Rename classes](#classes-in-new-packages)
4.  [Adapt your extensions](#extensions)
5.  [Adapt your templates](#templates)
6.  [Read what else behaves differently](#behaviour)

## Requirements

- PHP 8.4 or newer
- Symfony 7.4 LTS or 8.x
- Doctrine ORM 3 and DBAL 4

## Themes

The bundle has two themes: Bootstrap 5, the default, and a new one for Tailwind CSS 4 without any other library. The themes for other CSS frameworks are removed. If you used one of them, [switch to one of the two](./templates.md#choose-a-theme), or keep its directory from version 2 as [a theme of your own](./templates.md#a-theme-of-your-own) and adapt its templates as described [below](#templates).

The configuration key `template.field.debug`, its template and the constant `TemplateArea::FIELD_DEBUG` are removed. Delete the key from your configuration.

## Classes in New Packages

| Version 2 | Version 3 |
| :--- | :--- |
| `ValueObject\TemplateArea` | `View\TemplateArea` |
| `ValueObject\AutoGridMode` | `Grid\GridMode` |
| `Model\AutoGrid` | `Grid\AutoGrid` |
| `Model\Parameters` | [`Grid\GridContext`](./customization.md#the-grid-context) |
| `Model\FieldParameter` | `Definition\FieldDefinition` |
| `Condition\...Condition` | `Query\Filter\...Condition` |
| `Search\DefaultSearchService` | `Query\Search\DefaultSearch` |
| `ActionParameter\ActionParameterInterface` | `Request\ActionParameterInterface` |
| `Service\GridUrlGenerator` | `Request\GridUrlGenerator` |

The names are relative to `F0ska\AutoGridBundle\`. Attributes, events, exceptions, `Factory\AutoGridFactory`, `Action\ActionInterface`, `Action\AbstractAction`, `Action\AbstractEntityAction` and `View\ViewServiceInterface` keep their names. Classes marked `@internal` can change in any version.

## Extensions

### Rules for Single Records

A service with `RowActionPermissionInterface` becomes a [voter](./customization.md#rules-for-single-records), and the attribute names a security attribute instead of the service.

```php
// Version 2
#[RowActionPermission(service: ArticlePermission::class, actions: ['edit'])]

// Version 3
#[RowActionPermission(attribute: ArticleVoter::CHANGE, actions: ['edit'])]
```

The code of `isGranted(string $action, object $entity, Parameters $parameters)` moves to `voteOnAttribute()`. Its subject is the entity. If you need the action or the grid, add `withContext: true`; the subject is then a `RowAction` with `action`, `entity` and `grid`. `effect` stays as it was.

### Customizations

A service with `CustomizationInterface` becomes a listener of `CustomizeEvent`. What it changed decides where the code goes:

| Version 2, on `Parameters` or `AutoGrid` | Version 3 |
| :--- | :--- |
| Title, fields, permissions, scope, `customization` | [`CustomizeEvent`](./customization.md#change-a-grid-at-runtime) with `setGrid()`, `withDefinition()` and `with()` |
| Prepared forms | `formOptions` of a field in `CustomizeEvent`, or [`#[ActionFormType]`](./attributes.md) |
| Prepared pagination or view state | [`#[Template]`, `#[ViewTemplate]`](./templates.md) or a [view service](./customization.md#view-services); for one page `setContext()` and `setTemplate()` [in the controller](./customization.md#in-the-controller) |
| Response or template of `AutoGrid` | The controller, or a [custom action](./customization.md#custom-actions) |

```php
// Version 2
public function execute(AutoGrid $autoGrid, Parameters $parameters): void
{
    if ($autoGrid->getId() === 'articles') {
        $parameters->attributes['title'] = 'Articles of this week';
    }
}

// Version 3
#[AsEventListener(event: CustomizeEvent::EVENT_NAME . '.articles')]
public function customize(CustomizeEvent $event): void
{
    $event->setGrid($event->getGrid()->withDefinition(title: 'Articles of this week'));
}
```

The event comes earlier than a customization did: before forms are built and before records are loaded.

### Events

`getParameters()` is replaced by `getGrid()`, which returns a read-only `GridContext`. A listener that changed the parameters in place uses `CustomizeEvent` instead.

```php
// Version 2
$filter = $event->getParameters()->request['filter'] ?? [];

// Version 3
$filter = $event->getGrid()->state->get('filter', []);
```

### Exports

`ExportEvent` now contains the filter, the search and the order that the user sees, on all pages. Use `#[ExportAction('...', full: true)]` to export all records of the grid.

The query selects the entity and what its order needs. A listener that replaced the selection with `select()` extends it with `addSelect()`, or reads the values from the entities.

```php
// Version 2
$builder->select('article.title, article.status');

// Version 3
foreach ($event->getQueryBuilder()->getQuery()->toIterable() as $article) {
    $row = [$article->getTitle(), $article->getStatus()];
}
```

### Actions

`execute()` receives the `GridContext` and returns its result. `getCode()` is replaced by a [key of the service](./customization.md#how-extensions-are-registered).

```php
// Version 2
public function getCode(): string
{
    return 'publish';
}

public function execute(AutoGrid $autoGrid, Parameters $parameters): void
{
    $autoGrid->setTemplate('admin/article/publish.html.twig');
    $autoGrid->setContext($parameters->render(['entity' => $this->loadEntityForAction($parameters)]));
}

// Version 3, in a class with #[AsTaggedItem(index: 'publish')]
public function execute(GridContext $grid): Response|ActionTemplate
{
    return new ActionTemplate('admin/article/publish.html.twig', ['entity' => $this->loadEntity($grid)]);
}
```

### Action Parameters

`getCode()` is replaced by a key of the service in the same way. The second argument of `normalize()` is a `GridContext`.

### Filter Conditions

`FilterConditionInterface::apply()` and `FilterExpressionConditionInterface` are replaced by one method. It returns the condition instead of adding it to the query, and it serves `additionalFields` as well.

```php
// Version 2
public function apply(QueryBuilder $qb, string $column, FieldParameter $field, mixed $value): void
{
    $qb->andWhere("$column >= :minimum")->setParameter('minimum', $value);
}

// Version 3
public function buildExpression(
    RecordQueryBuilder $builder,
    string $path,
    FieldDefinition $field,
    mixed $value,
    GridContext $grid
): mixed {
    return "$path >= " . $builder->bind($value);
}
```

### Search Services

`SearchServiceInterface` is now `Query\Search\SearchInterface`. `QueryFieldResolver` is a method of the builder.

```php
// Version 2
public function apply(QueryBuilder $builder, string $term, array $fields, Parameters $parameters): void
{
    $builder
        ->andWhere($this->fieldResolver->resolve($builder, 'author.name') . ' = :name')
        ->setParameter('name', $term);
}

// Version 3
public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
{
    $builder->andWhere($builder->resolvePath('author.name') . ' = ' . $builder->bind($term));
}
```

### Queries on Associations

The name of an association is no longer an alias in the query.

```php
// Version 2
$factory->create(Article::class, queryExpression: 'author.active = true');

// Version 3: a value of the context ...
$factory->create(Article::class, context: ['author.active' => true]);

// ... or a subquery with an alias of its own.
$factory->create(
    Article::class,
    queryExpression: 'EXISTS (SELECT a.id FROM App\Entity\Author a WHERE a = article.author AND a.active = true)'
);
```

A condition or a search service uses `$builder->resolvePath('author.active')`.

The order that a condition or a search service adds can use fields of the entity and paths of to-one associations, but not a join of its own. To sort by a value from another join, such as a number of comments, make it a [virtual field with DQL](./fields.md#virtual-fields) and add `#[Sortable]`.

### View Services

`prepare()` receives the `GridContext` as its third argument instead of `$field->parameters`.

```php
// Version 2
public function prepare(object $entity, FieldParameter $field): array
{
    return ['value' => $field->parameters->customization['unit'] ?? ''];
}

// Version 3
public function prepare(object $entity, FieldDefinition $field, GridContext $grid): array
{
    return ['value' => $grid->customization['unit'] ?? ''];
}
```

### Other Services of the Bundle

Services from `Service\` that you injected are internal now. Extensions have three operations instead:

| Purpose | Version 3 |
| :--- | :--- |
| Load the record of an action | `loadEntity()` of `AbstractEntityAction` |
| Build a URL of the grid | `Request\GridUrlGenerator::generate($grid, $action, $parameters)` |
| Work with paths, aliases and parameters of a query | [`RecordQueryBuilder`](./customization.md#the-query-builder) |

### Attributes of Your Own

The grid no longer collects attributes that are not its own. Read them by reflection:

```php
// Version 2
$value = $field->attributes['my_attribute'] ?? null;

// Version 3
$attributes = (new ReflectionProperty($entity, $field->property))->getAttributes(MyAttribute::class);
$value = ($attributes[0] ?? null)?->newInstance()->value;
```

Data that a listener of `CustomizeEvent` prepares can be stored in `customization` of a `FieldDefinition`.

## Templates

`ag_run()` with its closures and the old variables are replaced by functions and the two variables `grid` and `view`.

| Version 2 | Version 3 |
| :--- | :--- |
| `ag_run(agActionUrl, 'edit', {id: entity.id})` | `ag_url(grid, 'edit', {id: ag_id(grid, entity)})` |
| `ag_run(agIsGranted, 'edit', entity)` | `ag_granted(grid, 'edit', entity)` |
| `ag_run(agIsRowActionGranted, 'publish', entity)` | `ag_granted(grid, 'publish', entity)` |
| `ag_run(agIsAnyGranted)` | `view.hasActionColumn` |
| `agId` | `grid.id` |
| `action` | `grid.action` |
| `message` | `grid.message` |
| `request.filter` | `grid.state.get('filter')` |
| `fields` | `view.fields` for the visible columns, `grid.fields` for all definitions |
| `attributes.title` | `grid.title` |
| `attributes.html_class` and other attributes | `grid.definition`, for example `grid.definition.htmlClasses` |
| `permissions` | `ag_granted()` |
| `route` | `grid.route` |
| `customization` | `grid.customization` |

Two more changes:

- A template of `#[Template]` that extends the original uses `{% extends view.theme ~ '/grid/column_value_action.html.twig' %}`, because `ag_template()` returns the template of the entity itself.
- `ag_render()` is safe HTML and returns its result; remove a `|raw` after it. It fails if the grid holds a response that the controller did not return.

Compare a copied template with the present one of the theme; the blocks have the same names and places.

## Behaviour

- **Grid id.** A `gridId` may contain only ASCII letters, digits, `_` and `-`, and it is used unchanged in URLs, permissions and events. Version 2 converted other characters silently. Rename such ids, also in `#[Permission(gridId: ...)]` and event names:

  ```php
  // Version 2
  $factory->create(Article::class, gridId: 'my articles');

  // Version 3
  $factory->create(Article::class, gridId: 'my-articles');
  ```

- **Fields behind a to-many association**, such as `tags:name`, are only shown. They cannot be filtered, searched or named in `additionalFields`. Filter by the association itself, which offers the list of tags, or write a [filter condition](./customization.md#filter-conditions) or a [search service](./customization.md#search-services) with a join of its own.
- **Choice labels** of a field come from `#[FormType]` and `#[FormOptions]` of the property. If only the form type of `#[ActionFormType]` defines the choices, repeat them there:

  ```php
  #[FormType(ChoiceType::class)]
  #[FormOptions(['choices' => ['Draft' => 'draft', 'Published' => 'published']])]
  private string $status = 'draft';
  ```

- **A `query_builder` with a limit** is offered as it is; the bundle does not restrict it further.
- **Identifiers** of a custom Doctrine type that converts its value in SQL, or that does not accept its own text, are not supported. Use a type whose text form can be read back, such as a UUID or a string; see [supported identifiers](./fields.md#supported-identifiers).
- **Field permissions** apply to filter, order and search as well: a field that the user cannot see cannot be used there.
- **`AssociatedField::$options`** is a list of attributes, such as `options: [new GridTruncate(100)]`.

---

[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | **Migration to 3.0**
