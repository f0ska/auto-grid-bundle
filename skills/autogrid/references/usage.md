# Grid integration

- Use a Doctrine-mapped entity with a single identifier; replace `App\Entity\Article` and the route/template names with the application's own classes and paths.
- Register `F0ska\AutoGridBundle\F0skaAutoGridBundle` and provide the CSS and JavaScript of Bootstrap 5 when using the default theme, or see [Themes](customization.md#themes) for Tailwind CSS.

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

- Preserve the response short-circuit: redirects, association search answers and responses of custom actions reach the browser only this way; `ag_render()` of a grid with a response throws an exception.
- Several grids on one page: create all of them with distinct `gridId` values, then return the first response, `$first->getResponse() ?? $second->getResponse() ?? $this->render(...)`.
- A `gridId` contains only ASCII letters, digits, `_` and `-`.
- Allow `GET` and `POST` on the route.

## Entity attributes and permissions

- Add these imports and attributes to the application's existing mapped entity; keep its Doctrine mapping.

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

- `Permission` applies at entity or field level and is repeatable; `allow: false` denies the action, `role` limits the rule to users with that role and gives all others the opposite, and `gridId` limits it to one grid.
- A field permission such as `#[Permission('grid', allow: false)]` hides that field in the list; configure create/edit/view permissions separately when needed.
- For per-record decisions, write a Symfony voter and name its security attribute: `F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission` with `attribute: ArticleVoter::CHANGE, actions: ['edit', 'delete']`. The subject is the entity, or with `withContext: true` an `F0ska\AutoGridBundle\Access\RowAction` with `action`, `entity` and `grid`.
- Custom record actions should extend `F0ska\AutoGridBundle\Action\AbstractEntityAction` and load the record with `loadEntity($grid)` to retain the scope and permission checks.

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
- Large associated tables: add `F0ska\AutoGridBundle\Attribute\EntityField\AssociationSearch('name')` to the association and publish the bundle's assets with `assets:install`.
- The full list of an association filter ignores the grid's scope; association search respects it.

## Scope and factory options

- Use `context: ['author' => $user]` for fixed field values: it restricts the records, assigns those values to new entities, and prevents editing/filtering these fields.
- Use `queryExpression` and `queryParameters` for additional query restrictions; these do not assign values to new entities.
- The root alias is the entity's short class name in camel case, `article` for `Article`; no other alias exists, so use a DQL subquery or `context` for associations.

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

- `initialAction` chooses the starting action; `initialParameters: ['id' => $id]` supplies an entity ID for edit/view, while `filter`, `order`, `limit` and `search` configure the first page. The user can change them; they are no scope.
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

- Embedded mode hides the title, the grid's create button and the form/view header bars; the application's template owns the surrounding page controls.
- Row actions and grid behavior remain active; actions with `ActionRoute` use their configured routes, and other actions use normal AutoGrid URL parameters.
- For an embedded entity form, an external submit button can target `form-{gridId}`, for example `<button type="submit" form="form-profile-articles">Save</button>`.
