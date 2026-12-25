[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | **Fields** | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)

# Fields and Associations

A grid takes its fields from the Doctrine mapping of the entity. This page describes what each kind of field can do and how to work with associations. The attributes themselves are listed in [Attributes](./attributes.md).

## What Each Kind of Field Supports

| Field | Show | Sort | Filter | Search | `additionalFields` | Edit |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Own field | yes | yes | yes | yes | yes | yes |
| To-one association | yes | by its key | yes | only with a service of your own | only for the filter of an association | yes |
| Field of a to-one association (`author:email`) | yes | yes | yes | yes | yes | no |
| To-many association | yes | no | yes | no | only for the filter of an association | yes |
| Field of a to-many association (`tags:name`) | yes | no | no | no | no | no |
| Virtual field without DQL | yes | no | no | no | no | no |
| Virtual field with DQL | yes | yes | no | no | no | no |

- "Field of an association" means a field that [`#[AssociatedField]`](./attributes.md) adds to the grid. `#[Searchable]` can name a field of a to-one association without it, such as `author.email`.
- "By its key" means the identifier of the associated record and not its label. To sort by a name, use the field of the association, such as `author:name`.
- The bundled search compares texts and fails on an association. Name a field of it, such as `author.name`.
- Only the owning side of an association can be edited. Doctrine does not save the inverse side.
- An own field of the type `binary` or `blob` is only shown. It can be edited, sorted and filtered if you give it a [`#[FormType]`](./attributes.md).
- `#[Searchable]`, `additionalFields` and the `direction` of `#[Sortable]` fail with an error that names the entity and the field if they ask for something with "no". So does an `#[AssociatedField]` that asks for a filter on a field of a to-many association.
- `#[Sortable]` without a `direction` on a field that cannot be sorted, and `#[Filterable]` on a virtual field, have no effect.
- For a filter or a search on a field of a to-many association, write a [filter condition](./customization.md#filter-conditions) or a [search service](./customization.md#search-services) of your own.

### Defaults

Without any attribute:

- Every field is shown and can be edited, except the identifier, which is not edited.
- A field with an index, a unique constraint or the identifier can be sorted and filtered. Other fields need `#[Sortable]` and `#[Filterable]`.
- Every association can be filtered.
- Form types come from the Doctrine and validation metadata, as in any Symfony form.

### Filter by Type

| Field | Filter condition | Form field |
| :--- | :--- | :--- |
| `string` | starts with the text | text |
| `text`, `json`, `simple_array` | contains the text | text |
| Boolean | is equal | yes / no |
| Date, date and time, time | between "from" and "to" | two date fields |
| `string` with choices, string enum | starts with the value | the choices of the field |
| Association | has the selected record | list of records |
| Any other | is equal | text or number |

[`#[Filterable]`](./attributes.md) replaces the condition, the form type and the form options. Use `ExactCondition` for a choice field if one of its values is the beginning of another one, such as `paid` and `paid_back`.

## Supported Identifiers

Any single identifier works, whatever the name of the property: integers, strings, UUIDs, ULIDs, and an identifier that is itself a to-one association.

Not supported are:

- composite keys, and
- keys of a custom Doctrine type that converts its value in SQL or does not accept its own text as a value.

A grid of such an entity is an error. An association with such an entity can be shown and edited, but not filtered.

A record whose string key starts with `~` cannot be chosen in the [full list](#full-list) of a filter. [Association search](#association-search) can find it.

A key without `#[ORM\GeneratedValue]` is not in the form of a new record either. Set it in a listener of [`SaveEvent`](./customization.md#events) or in the constructor of the entity.

Do not write `entity.id` in your templates: `ag_id(grid, entity)` gives the identifier of any entity as it is used in URLs and forms.

## Associations

### Labels

An associated record is shown by a label, the same one in cells, pages, filters and forms:

1. `choice_label` of `#[FormOptions]`, a property or a callback;
2. otherwise the first mapped field whose name contains a word of `form.relation_label_candidates` in the [configuration](./global-configuration.md), such as `title` or `fullName` for the words `title` and `name`; the words are tried in their order, and upper and lower case are equal;
3. otherwise the identifier.

```php
#[ORM\ManyToOne]
#[FormOptions(['choice_label' => 'fullName'])]
private ?Author $author = null;
```

### Fields of an Association

```php
#[ORM\ManyToOne]
#[AssociatedField('email', label: 'Author e-mail', canFilter: true)]
private ?Author $author = null;
```

The new field has the name `author:email`. Use this name in `initialParameters`, `additionalFields` and `ag_url()`.

### Full List

By default a filter and a form offer all associated records in a select box.

**The full list of a filter ignores the scope of the grid.** A grid of the articles of one author can offer a tag that only other authors use; choosing it gives an empty result. The records of the grid always stay in the scope. Restrict the list with `query_builder` if the other names must not be seen, or use association search.

```php
#[ORM\ManyToOne]
#[FormOptions(['query_builder' => new ActiveAuthors()])]
private ?Author $author = null;
```

```php
namespace App\Form;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

final class ActiveAuthors
{
    public function __invoke(EntityRepository $repository): QueryBuilder
    {
        return $repository->createQueryBuilder('active_author')
            ->andWhere('active_author.active = true')
            ->orderBy('active_author.name');
    }
}
```

A record whose author is not active any more would lose the author when it is edited. If the list must also contain the present choice, make it depend on the record in a [`CustomizeEvent`](./customization.md#events):

```php
namespace App\EventListener;

use App\Entity\Article;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: CustomizeEvent::EVENT_NAME . '.articles')]
final class OfferActiveAuthors
{
    public function __invoke(CustomizeEvent $event): void
    {
        $grid = $event->getGrid();
        if ($grid->action !== 'create' && $grid->action !== 'edit') {
            return;
        }

        $id = $grid->state->get('id');
        $authors = static fn(EntityRepository $repository): QueryBuilder => $repository
            ->createQueryBuilder('choice')
            ->where('choice.active = true')
            ->orWhere('choice.id IN (SELECT IDENTITY(a.author) FROM ' . Article::class . ' a WHERE a.id = :id)')
            ->setParameter('id', $id)
            ->orderBy('choice.name');

        $field = $grid->definition->fields['author'];
        $event->setGrid($grid->with(definition: $grid->definition->withField(
            $field->with(formOptions: ['query_builder' => $authors] + $field->formOptions)
        )));
    }
}
```

### Association Search

A select box with thousands of records is slow. `#[AssociationSearch]` loads the records from the server while the user types:

```php
#[ORM\ManyToOne]
#[AssociationSearch('name')]
private ?Author $author = null;
```

- The name is a field of the associated entity itself, not a path.
- The field is searched in every form of the grid: the filters and the form of a record.
- **A filter respects the scope of the grid**: it offers only records that a record in the scope refers to. The form of a record offers all records that the options of the field allow.
- In the form of a record, the server checks a submitted value against the same records.
- The value of a filter is a part of the URL and is not checked against the offered records: every valid identifier is accepted. The grid still shows only records of its scope.
- At most 20 records are shown, and a note tells the user to refine the term if there are more.
- It works in the route of the grid and needs no controller of its own, but the controller must return [`getResponse()`](./installation.md#first-grid).
- [Publish the assets](./installation.md#published-asset) of the bundle.

For another kind of search, such as several fields, name a [search service](./customization.md#search-services) for the associated entity:

```php
#[AssociationSearch('name', service: AuthorSearch::class)]
private ?Author $author = null;
```

Association search does not support:

- a form type that is not based on `EntityType`;
- the form options `choices`, `choice_loader` and `expanded`;
- a `query_builder` with a limit or an offset;
- a `query_builder` whose alias is the alias of the grid, such as `article` in a grid of `Article`; use an alias of its own as in the example above;
- a field that a form type of `#[ActionFormType]` defines itself; it stays as you defined it.

## Virtual Fields

A property without a mapping becomes a field with `#[VirtualColumn]`. It is read-only.

**With DQL**, the database computes the value for all rows in one query, and the field can be sorted:

```php
#[VirtualColumn(dql: 'SELECT COUNT(c.id) FROM App\Entity\Comment c WHERE c.article = {this}')]
#[Sortable]
public ?int $commentCount = null;
```

`{this}` is the record that has the property, and `{root}` is the record of the grid. They differ when an `#[AssociatedField]` shows the virtual field of an associated entity.

**Without DQL**, a [view service](./customization.md#view-services) computes the value for each row:

```php
#[VirtualColumn]
#[ViewService(ReadingTimeViewService::class)]
public ?int $readingTime = null;
```

or a listener of `GridEvent` fills the property for the whole page at once. Prefer the listener if the values need a query or a request to another system, see [events](./customization.md#events).

---

[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | **Fields** | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)
