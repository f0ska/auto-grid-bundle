[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | **Attributes** | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)

# Attributes

Attributes configure the grid of an entity. All of them are optional.

- Class attributes are in `F0ska\AutoGridBundle\Attribute\Entity\`.
- Property attributes are in `F0ska\AutoGridBundle\Attribute\EntityField\`.
- Access attributes are `F0ska\AutoGridBundle\Attribute\Permission` and the classes in the namespace of the same name.

A mistake, such as an unknown field name, is an error that names the entity and the field. Titles, labels and other texts for the user go through the Symfony translator.

## Example

```php
namespace App\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Attribute\Entity\Title;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\EntityField\FormType;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\VirtualColumn;
use F0ska\AutoGridBundle\Attribute\Permission;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

#[ORM\Entity]
#[Title('Articles')]
#[Searchable(fields: ['title', 'content', 'author.name'])]
#[Permission('delete', role: 'ROLE_ADMIN')]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Filterable]
    #[Sortable]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Permission('grid', allow: false)]
    private ?string $content = null;

    #[ORM\Column(length: 16)]
    #[FormType(ChoiceType::class)]
    #[FormOptions(['choices' => ['Draft' => 'draft', 'Published' => 'published']])]
    #[Filterable]
    private string $status = 'draft';

    #[ORM\Column(nullable: true)]
    #[Label('Published')]
    #[Filterable]
    #[Sortable(direction: 'desc')]
    private ?DateTimeImmutable $publishedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[AssociatedField('email', label: 'Author e-mail')]
    private ?Author $author = null;

    /** @var Collection<int, Tag> */
    #[ORM\ManyToMany(targetEntity: Tag::class)]
    private Collection $tags;

    #[VirtualColumn(dql: 'SELECT COUNT(c.id) FROM App\Entity\Comment c WHERE c.article = {this}')]
    #[Label('Comments')]
    #[Sortable]
    public ?int $commentCount = null;

    public function __construct()
    {
        $this->tags = new ArrayCollection();
    }

    // Getters and setters
}
```

The examples in this documentation use this entity.

## Class Attributes

<details>
<summary><strong>ActionButtonDisplay</strong></summary>

Shows or hides the button of an action on one kind of page. It does not change the access to the action; use `#[Permission]` for that. Repeatable.

```php
#[ActionButtonDisplay('delete', displayOnGrid: false)]
#[ActionButtonDisplay('edit', displayOnView: false)]
class Article
{
    // ...
}
```

| Argument | Meaning |
| :--- | :--- |
| `buttonAction` | Action code: `view`, `edit` or `delete` |
| `displayOnGrid`, `displayOnCreate`, `displayOnEdit`, `displayOnView` | `true` or `false`; the [configuration](./global-configuration.md) decides if left out |
</details>

<details>
<summary><strong>ActionFormType</strong></summary>

Uses a form type of your own for the forms of the grid. Repeatable.

```php
#[ActionFormType(CreateArticleType::class, actions: ['create'])]
#[ActionFormType(EditArticleType::class, actions: ['edit'])]
class Article
{
    // ...
}
```

- `actions` is `['create', 'edit']` if left out. The other forms are `filter`, `advanced_filter`, `mass`, `export` and `delete`. The form of `search` cannot be replaced.
- The grid adds its own fields to your form. A field that your form already has under the same name stays as you defined it, and a field that the user may not edit is removed.
- Labels of choices in cells come from `#[FormType]` and `#[FormOptions]` of the field, not from this form.
- Use a [`SaveEvent`](./customization.md#events) for unmapped fields.
</details>

<details>
<summary><strong>ActionRoute</strong></summary>

Sends an action to a route of your own.

```php
#[ActionRoute(action: 'view', route: 'article_show')]
class Article
{
    // ...
}
```

- `route` is the action code if left out. `parameters` names the parameters that the route receives from [`routeParameters`](./optional-factory-arguments.md#routeprefix-and-routeparameters) or from the current route; `id` is always passed.
- The identifier of a record has the name `id` here, whatever the name of the property is. Write the route as `/articles/{id}`; another name, such as `{number}`, does not receive it.
- The action can also have a code of your own, for example for a button in a [row template](./customization.md#custom-actions).
- Your route must check the access itself. The delete button sends a `POST` request with the form `delete-{gridId}`, whose field `id` has the identifier.
</details>

<details>
<summary><strong>AdvancedFilter</strong></summary>

Puts all filters into one form.

```php
#[AdvancedFilter(display: 'inline', collapsed: false)]
class Article
{
    // ...
}
```

| Argument | Default | Meaning |
| :--- | :--- | :--- |
| `enabled` | `true` | |
| `display` | `'modal'` | `'modal'` opens a dialog, `'inline'` shows the form above the list |
| `collapsed` | `true` | Whether the inline form is closed until the user opens it, also after it was sent |

The closed inline form shows the number of active filters and a link that resets them.
</details>

<details>
<summary><strong>ExportAction</strong></summary>

Adds an entry to the export menu. The bundle selects the records and dispatches an `ExportEvent`; a listener of yours writes the file. See [exports](./customization.md#exports). Repeatable.

```php
#[ExportAction('Export this view', code: 'view')]
#[ExportAction('Export all articles', code: 'all', role: 'ROLE_ADMIN', full: true)]
class Article
{
    // ...
}
```

| Argument | Meaning |
| :--- | :--- |
| `name` | Text of the entry |
| `code` | Code in the event; made from the name if left out |
| `role` | Role that the user needs |
| `full` | `false` exports what the filter and the search show, in the current order; `true` exports the whole scope of the grid in the default order |
</details>

<details>
<summary><strong>Fieldset</strong></summary>

Groups fields on form and view pages. Assign the fields with `#[AddToFieldset]`. Repeatable.

```php
#[Fieldset('Content', class: 'col-md-8')]
#[Fieldset('Publication', class: 'col-md-4', code: 'publication')]
class Article
{
    // ...
}
```
</details>

<details>
<summary><strong>FormThemes</strong></summary>

Uses other Twig form themes for the forms of this entity.

```php
#[FormThemes(['form/admin_theme.html.twig'])]
class Article
{
    // ...
}
```
</details>

<details>
<summary><strong>HasCustomAction</strong></summary>

Keeps the column for row buttons when none of the bundled buttons is available. Use it when your own row template shows other buttons.

```php
#[HasCustomAction]
class Article
{
    // ...
}
```
</details>

<details>
<summary><strong>HtmlClass</strong></summary>

Adds CSS classes to the table.

```php
#[HtmlClass(table: 'table-sm', actionColumn: 'col-2', massActionColumn: 'col-1')]
class Article
{
    // ...
}
```

The arguments are `table`, `thead`, `tbody`, `tfoot`, `theadBtn`, `tbodyBtn`, `tfootBtn`, `theadLink`, `theadLinkActive`, `theadBtnActive`, and for the columns of buttons and check boxes `actionColumn`, `actionColumnHeader`, `actionColumnValue`, `massActionColumn`, `massActionColumnHeader`, `massActionColumnValue`.

A table that is wider than its container scrolls sideways, and the buttons at its end can be out of view. These classes keep the column of buttons in view. The classes of a column replace those of the theme, so the example repeats them.

```php
// Bootstrap 5
#[HtmlClass(
    actionColumnHeader: 'position-sticky end-0 z-1 text-end text-nowrap align-middle',
    actionColumnValue: 'position-sticky end-0 text-end text-nowrap pt-0 pb-0 align-middle',
)]
class Article
{
    // ...
}
```

```php
// Tailwind CSS 4
#[HtmlClass(
    actionColumnHeader: 'md:sticky md:right-0 bg-zinc-50 py-2 pr-4 pl-3 text-right align-middle whitespace-nowrap',
    actionColumnValue: 'md:sticky md:right-0 bg-white [tr:hover>&]:bg-zinc-50 py-1 pr-4 pl-3 text-right align-middle whitespace-nowrap',
)]
class Article
{
    // ...
}
```

- The column covers a large part of a phone screen if its buttons have texts. The Tailwind example is sticky only from the `md` width on. Bootstrap has no such class, so use one of your own there.
- The column needs an opaque background. If your rows have colors of their own, give the column the same ones.
</details>

<details>
<summary><strong>MassAction</strong></summary>

Adds an action for the selected rows. The bundle dispatches a `MassEvent` with the identifiers; a listener of yours does the work. See [mass actions](./customization.md#mass-actions). Repeatable.

```php
#[MassAction('Publish', code: 'publish')]
#[MassAction('Archive', code: 'archive', role: 'ROLE_ADMIN')]
class Article
{
    // ...
}
```

`code` is made from the name if left out.
</details>

<details>
<summary><strong>PageLimits</strong></summary>

Sets the page sizes. The first one is the default.

```php
#[PageLimits([25, 50, 100])]
class Article
{
    // ...
}
```
</details>

<details>
<summary><strong>RedirectOnSubmit</strong></summary>

Sets the action that follows after a record was saved. The default is `view`.

```php
#[RedirectOnSubmit('grid')]
class Article
{
    // ...
}
```

If the user may not use the action, the next allowed one of `view`, `grid`, `edit` and `create` follows.
</details>

<details>
<summary><strong>RowActionPermission</strong></summary>

Lets a security voter decide about actions of a single record. It hides the buttons and blocks the requests. See [rules for single records](./customization.md#rules-for-single-records). Repeatable.

```php
#[RowActionPermission('article.change', actions: ['edit', 'delete'])]
#[RowActionPermission('article.locked', actions: ['delete'], effect: RowActionPermission::Deny)]
class Article
{
    // ...
}
```

| Argument | Meaning |
| :--- | :--- |
| `attribute` | Security attribute that a voter knows |
| `actions` | Action codes, also those of mass actions and of your own actions |
| `effect` | `RowActionPermission::Allow` (default): the action needs a positive vote; `RowActionPermission::Deny`: a positive vote blocks the action |
| `withContext` | `true` gives the voter a `RowAction` with the action, the record and the grid instead of the record |
</details>

<details>
<summary><strong>Searchable</strong></summary>

Adds a search field to the grid.

```php
#[Searchable(fields: ['title', 'content', 'author.email'])]
class Article
{
    // ...
}
```

| Argument | Default | Meaning |
| :--- | :--- | :--- |
| `fields` | | Own fields and fields of to-one associations |
| `service` | bundled search | [Search service](./customization.md#search-services) of your own |
| `minLength`, `maxLength` | `1`, `255` | Allowed length of the term |
| `fieldSelector` | `false` | Whether the user can choose among the fields |

A record matches if one of the fields contains the term. Fields that the user may not see are left out.
</details>

<details>
<summary><strong>Template</strong></summary>

Replaces the template of one area for this entity. Repeatable. The areas are the constants of `TemplateArea`; see [Templates](./templates.md).

```php
use F0ska\AutoGridBundle\View\TemplateArea;

#[Template(TemplateArea::BEFORE, 'admin/article/intro.html.twig')]
#[Template(TemplateArea::GRID_COLUMN_VALUE_ACTION, 'admin/article/row_actions.html.twig')]
class Article
{
    // ...
}
```
</details>

<details>
<summary><strong>Title</strong></summary>

Sets the title of the grid.

```php
#[Title('Articles')]
class Article
{
    // ...
}
```
</details>

## Access Control

<details>
<summary><strong>Permission</strong></summary>

Allows or denies an action (on the class) or a field (on the property). Repeatable.

```php
#[Permission('delete', role: 'ROLE_ADMIN')]
#[Permission('create', allow: false, gridId: 'blog-articles')]
class Article
{
    #[Permission('grid', allow: false)]
    private ?string $content = null;

    #[Permission(allow: false)]
    #[Permission('view')]
    private ?string $source = null;
}
```

| Argument | Default | Meaning |
| :--- | :--- | :--- |
| `action` | all actions | Action code |
| `allow` | `true` | |
| `role` | none | The rule applies to users with the role; for all others the result is the opposite |
| `gridId` | all grids | Id of one grid |

The most specific rule wins: a rule with action and grid id, then one with an action, then one with a grid id, then one with neither. Among equal rules the last one wins.

The bundled actions are `grid`, `view`, `create`, `edit`, `delete`, `filter`, `advanced_filter`, `search`, `mass` and `export`. Your own actions, mass actions and routes have the codes that you gave them.

A field that the user may see neither in the list nor on the page of a record cannot be filtered, sorted or searched either, unless a rule for `filter`, `advanced_filter` or `search` allows it.
</details>

<details>
<summary><strong>DisallowActionsByDefault</strong></summary>

Denies every action that has no `#[Permission]`.

```php
#[DisallowActionsByDefault]
#[Permission('grid')]
#[Permission('view')]
class Article
{
    // ...
}
```
</details>

<details>
<summary><strong>DisallowFieldsByDefault</strong></summary>

Denies every field that has no `#[Permission]`.

```php
#[DisallowFieldsByDefault]
class Article
{
    #[Permission]
    private ?string $title = null;
}
```
</details>

## Property Attributes

<details>
<summary><strong>AddToFieldset</strong></summary>

Puts a field into a `#[Fieldset]`, by its name or code.

```php
#[AddToFieldset('publication')]
private ?DateTimeImmutable $publishedAt = null;
```
</details>

<details>
<summary><strong>AssociatedField</strong></summary>

Shows a field of an associated entity. Repeatable. See [fields of an association](./fields.md#fields-of-an-association).

```php
#[ORM\ManyToOne]
#[AssociatedField('email', label: 'Author e-mail', position: 5, canFilter: true, canSort: true)]
#[AssociatedField('biography', options: [new GridTruncate(100)])]
#[Permission(allow: false)] // Hides the author itself.
private ?Author $author = null;
```

| Argument | Meaning |
| :--- | :--- |
| `name` | Mapped or virtual field of the associated entity |
| `label`, `position` | As `#[Label]` and `#[Position]` |
| `canFilter`, `canSort` | As `#[Filterable]` and `#[Sortable]`; not for a to-many association |
| `options` | List of other property attributes for the field |

Attributes on the property of the associated entity apply as well; the arguments here win. The access is decided by the `#[Permission]` rules of the associated entity.
</details>

<details>
<summary><strong>AssociationSearch</strong></summary>

Searches the associated records on the server instead of loading all of them. See [association search](./fields.md#association-search).

```php
#[ORM\ManyToOne]
#[AssociationSearch('name')]
private ?Author $author = null;
```
</details>

<details>
<summary><strong>ColumnHtmlClass</strong></summary>

Adds CSS classes to a column.

```php
#[ColumnHtmlClass(columnClass: 'text-end', headerClass: 'col-2', valueClass: 'fw-bold')]
private ?string $price = null;
```

`columnClass` applies to the header and the values. The classes are added to those of the theme; `override: true` replaces them.
</details>

<details>
<summary><strong>Filterable</strong></summary>

Adds a filter to the column, or removes it with `enabled: false`.

```php
#[Filterable]
private ?string $title = null;
```

```php
#[Filterable(condition: ContainsCondition::class, additionalFields: ['subtitle', 'author:name'])]
private ?string $title = null;
```

```php
#[Filterable(condition: InCondition::class)] // Several statuses at once.
private string $status = 'draft';
```

| Argument | Meaning |
| :--- | :--- |
| `enabled` | `true` if left out |
| `condition` | Bundled or [own](./customization.md#filter-conditions) condition; [chosen by type](./fields.md#filter-by-type) if left out |
| `formType`, `formOptions` | Form field of the filter; taken from the field if left out |
| `additionalFields` | Other fields of the grid that are compared with the same value; a record matches if one of the fields does |

The bundled conditions are in `F0ska\AutoGridBundle\Query\Filter\`:

| Condition | Matches |
| :--- | :--- |
| `ExactCondition` | The value |
| `InCondition` | One of several values |
| `StartsWithCondition` | A text that starts with the value |
| `ContainsCondition` | A text that contains the value |
| `RangeCondition` | Values from `from` to `to`; one of them can be empty |
| `AssociationCondition` | An associated record, or one of several with `formOptions: ['multiple' => true]` |

`%` and `_` in the text of the user have no special meaning.
</details>

<details>
<summary><strong>FormType / FormOptions</strong></summary>

Set the form field of the property. The filter and the labels in the list use the same choices.

```php
#[FormType(ChoiceType::class)]
#[FormOptions(['choices' => ['Draft' => 'draft', 'Published' => 'published']])]
private string $status = 'draft';
```

```php
#[FormOptions(['help' => 'Shown below the title.'])]
private ?string $subtitle = null;
```
</details>

<details>
<summary><strong>GridTruncate</strong></summary>

Sets the maximum length of the text in a cell. `0` shows the whole text.

```php
#[GridTruncate(100)]
private ?string $content = null;
```
</details>

<details>
<summary><strong>Label</strong></summary>

Sets the label of the field.

```php
#[Label('Published')]
private ?DateTimeImmutable $publishedAt = null;
```
</details>

<details>
<summary><strong>Position</strong></summary>

Sets the place of the field; lower numbers come first. The default is `0`.

```php
#[Position(-10)]
private ?string $title = null;
```
</details>

<details>
<summary><strong>Sortable</strong></summary>

Lets the user sort by the field. With `direction` the field is also part of the default order.

```php
#[Sortable(direction: 'desc', priority: 1)]
private ?DateTimeImmutable $publishedAt = null;
```

| Argument | Meaning |
| :--- | :--- |
| `direction` | `'asc'` or `'desc'` for the default order |
| `priority` | Place in a default order of several fields; the highest comes first |
| `allowed` | `false` removes the sort links, for example of a field with an index |
</details>

<details>
<summary><strong>ValuePrefix / ValueSuffix</strong></summary>

Put a text before or after a text or number.

```php
#[ValueSuffix(' min')]
private ?int $duration = null;
```
</details>

<details>
<summary><strong>ViewService</strong></summary>

Prepares the value with a [view service](./customization.md#view-services) of yours.

```php
#[ViewService(ReadingTimeViewService::class)]
private ?int $readingTime = null;
```
</details>

<details>
<summary><strong>ViewTemplate</strong></summary>

Shows the value with a [template](./templates.md#template-of-a-value) of yours.

```php
#[ViewTemplate('admin/article/_status.html.twig')]
private string $status = 'draft';
```
</details>

<details>
<summary><strong>VirtualColumn</strong></summary>

Makes a field of a property without a mapping. See [virtual fields](./fields.md#virtual-fields).

```php
#[VirtualColumn(dql: 'SELECT COUNT(c.id) FROM App\Entity\Comment c WHERE c.article = {this}')]
public ?int $commentCount = null;
```
</details>

---

[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | **Attributes** | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)
