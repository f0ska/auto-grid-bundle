# Grid integration

- Use a Doctrine-mapped entity; replace `App\Entity\Article` and the route/template names with the application's own classes and paths.
- Register `F0ska\AutoGridBundle\F0skaAutoGridBundle` and provide the Bootstrap 5 assets when using the default theme.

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
        return $grid->getResponse() ?? $this->render(
            'admin/articles.html.twig', ['grid' => $grid]
        );
    }
}
```

```twig
{% extends 'base.html.twig' %}
{% block body %}{{ ag_render(grid) }}{% endblock %}
```

- Preserve the response short-circuit: factory processing can produce action responses and redirects.
- Give coexisting grids distinct `gridId` values.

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

- `Permission` applies at entity or field level and is repeatable; `allow: false` disables the chosen action, while `role` adds its security requirement.
- A field permission such as `#[Permission('grid', allow: false)]` hides that field in the grid; configure create/edit/view permissions separately when needed.
- For per-row decisions, implement `F0ska\AutoGridBundle\RowActionPermission\RowActionPermissionInterface::isGranted(string $action, object $entity, F0ska\AutoGridBundle\Model\Parameters $parameters): bool` and register the service with `autogrid.row_action_permission`.
- Use `F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission` with `service: MyRowPermission::class, actions: ['edit', 'delete']` to select the row permission service for those actions.
- Custom row actions should extend `F0ska\AutoGridBundle\Action\AbstractEntityAction` to retain entity loading and row permission checks.

## Scope and factory options

- Use `context: ['author' => $user]` for fixed field values: it adds equality constraints, assigns those values to new entities, and prevents editing/filtering the contextualized fields.
- Use `queryExpression` and `queryParameters` for additional query restrictions; these do not assign values to new entities.
- Resolve the root alias from the installed metadata/query implementation; a simple `Article` entity uses `article`.

```php
use App\Entity\Article;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;

$grid = $factory->create(
    Article::class,
    context: ['author' => $user],
    queryExpression: 'article.published = :published',
    queryParameters: new ArrayCollection([new Parameter('published', true)])
);
```

- `initialAction` chooses the starting action; `initialParameters: ['id' => $id]` supplies an entity ID for edit/view, while `filter` and `order` configure initial navigation state.
- `routePrefix` and `routeParameters` support routes selected through `F0ska\AutoGridBundle\Attribute\Entity\ActionRoute`.
- `customization` carries arbitrary extension data; it does not select which customization services execute.

## Embedded grids

```php
use App\Entity\Article;
use F0ska\AutoGridBundle\ValueObject\AutoGridMode;

$grid = $factory->create(
    Article::class,
    gridId: 'profile-articles',
    context: ['author' => $user],
    mode: AutoGridMode::Embedded
);
```

- Embedded mode hides the instance title, grid create button, form/view header bars, and scroll-up buttons; the application's template owns the surrounding page controls.
- Row actions and grid behavior remain active; actions with `ActionRoute` use their configured routes, and other actions use normal AutoGrid URL parameters.
- For an embedded entity form, an external submit button can target `form-{gridId}`, for example `<button type="submit" form="form-profile-articles">Save</button>`.
