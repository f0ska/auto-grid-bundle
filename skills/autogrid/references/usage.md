# Grid integration

- Use a Doctrine-mapped entity with a single identifier.
- Replace `App\Entity\Article` and the route and template names in the examples with those of the application.
- Register `F0ska\AutoGridBundle\F0skaAutoGridBundle`.
- Default theme -> provide the CSS and JavaScript of Bootstrap 5.
- Tailwind CSS -> follow [Themes](customization.md#themes).

```php
namespace App\Controller;

use App\Entity\Article;
use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
    #[Route('/admin/articles', name: 'admin_articles')]
    public function index(AutoGridFactory $factory): Response
    {
        $grid = $factory->create(Article::class);

        return $grid->getResponse() ?? $this->render('admin/articles.html.twig', ['grid' => $grid]);
    }
}
```

```twig
{% extends 'base.html.twig' %}
{% block body %}{{ ag_render(grid) }}{% endblock %}
```

- Return `getResponse()` before rendering, as in the example.
- `ag_render()` of a grid with a response throws an exception.
- Several grids on one page -> give them distinct `gridId` values.
- Several grids on one page -> create all of them before returning a response.
- Several grids on one page -> return the first response: `$first->getResponse() ?? $second->getResponse() ?? $this->render(...)`.
- A `gridId` contains only ASCII letters, digits, `_` and `-`.
- Allow `GET` and `POST` on the route.

## Entity attributes and permissions

- Add these imports and attributes to the application's existing mapped entity.
- Keep the Doctrine mapping of the entity.

```php
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\Permission;

#[Searchable(fields: ['title'])]
#[Permission('delete', role: 'ROLE_ADMIN')]
class Article
{
    #[Label('Title')]
    #[Filterable]
    #[Sortable(direction: 'asc')]
    private string $title = '';
}
```

- `Permission` applies at entity or field level and is repeatable.
- `Permission(allow: false)` denies the action.
- `Permission(role: ...)` limits the rule to users with that role and gives all others the opposite.
- `Permission(gridId: ...)` limits the rule to one grid.
- `#[Permission('grid', allow: false)]` on a field hides the field only in the list.
- Configure the `create`, `edit` and `view` permissions of a field separately when needed.
- Per-record decision -> write a Symfony voter.
- Per-record decision -> name the security attribute of the voter with `F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission`, such as `attribute: ArticleVoter::CHANGE, actions: ['edit', 'delete']`.
- The subject of the voter is the entity.
- `RowActionPermission(withContext: true)` -> the subject of the voter is an `F0ska\AutoGridBundle\Access\RowAction` with `action`, `entity` and `grid`.
- Custom record action -> extend `F0ska\AutoGridBundle\Action\AbstractEntityAction`.
- Custom record action -> load the record with `loadEntity($grid)`, which applies the scope and the row rules.

## What fields support

| Field | Sort | Filter | Search | Edit |
| --- | --- | --- | --- | --- |
| Own field | yes | yes | yes | yes |
| To-one association | by key | yes | only with an own service; name `author.name` instead | yes |
| Field of a to-one association, `AssociatedField` | yes | yes | yes | no |
| To-many association | no | yes | no | yes |
| Field of a to-many association | no | no | no | no |
| `VirtualColumn` without DQL | no | no | no | no |
| `VirtualColumn` with DQL | yes | no | no | no |

- Name a field of an association `author:email` in filters, orders and `additionalFields`.
- Large associated table -> add `F0ska\AutoGridBundle\Attribute\EntityField\AssociationSearch('name')` to the association.
- `AssociationSearch` -> publish the bundle's assets with `assets:install`.
- The full list of an association filter ignores the grid's scope.
- The list of association search in a filter respects the grid's scope.

## Scope and factory options

- Fixed field value -> use `context: ['author' => $user]`.
- `context` restricts the records, assigns its values to new entities, and prevents editing and filtering of its fields.
- Additional query restriction -> use `queryExpression` and `queryParameters`.
- `queryExpression` and `queryParameters` assign no values to new entities.
- The root alias is the entity's short class name in camel case, `article` for `Article`.
- `queryExpression` can use no other alias of the grid query.
- Restriction by an association -> use a DQL subquery or `context`.

```php
use App\Entity\Article;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;

$grid = $factory->create(
    Article::class,
    context: ['author' => $author],
    queryExpression: 'article.status = :status',
    queryParameters: new ArrayCollection([new Parameter('status', 'published')])
);
```

- `initialAction` chooses the starting action.
- `initialParameters: ['id' => $id]` supplies the entity ID for `edit` and `view`.
- `filter`, `order`, `limit` and `search` in `initialParameters` configure the first page.
- The user can change `initialParameters`; do not use them as a scope.
- `routePrefix` and `routeParameters` support routes selected through `F0ska\AutoGridBundle\Attribute\Entity\ActionRoute`.
- `customization` carries arbitrary data for extension code.

## Embedded grids

```php
use App\Entity\Article;
use F0ska\AutoGridBundle\Grid\GridMode;

$grid = $factory->create(
    Article::class,
    gridId: 'profile-articles',
    context: ['author' => $author],
    mode: GridMode::Embedded
);
```

- Embedded mode hides the title, the grid's create button and the header bars of the form and view pages.
- Embedded mode -> provide the surrounding page controls in the application's template.
- Row actions and grid behavior remain active in embedded mode.
- An action with `ActionRoute` uses its configured route.
- An action without `ActionRoute` uses the normal AutoGrid URL parameters.
- External submit button of an embedded entity form -> target `form-{gridId}`, for example `<button type="submit" form="form-profile-articles">Save</button>`.
