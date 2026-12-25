[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | **Factory Arguments** | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)

# Optional Factory Arguments

`AutoGridFactory::create()` needs only the entity class. All other arguments are optional; pass them by name.

| Argument | Purpose |
| :--- | :--- |
| [`gridId`](#gridid) | Name of the grid in URLs, permissions and events |
| [`queryExpression`, `queryParameters`](#queryexpression-and-queryparameters) | Restrict the records with DQL |
| [`context`](#context) | Restrict the records to fixed field values, also for new records |
| [`initialAction`, `initialParameters`](#initialaction-and-initialparameters) | First page of the grid |
| [`routePrefix`, `routeParameters`](#routeprefix-and-routeparameters) | Routes of `#[ActionRoute]` |
| [`mode`](#mode) | Full page or embedded content |
| [`customization`](#customization) | Data for your own extensions |

The records that `queryExpression` and `context` leave are the **scope** of the grid. Everything stays inside it: the list, single records, search, mass actions and exports. A record outside the scope cannot be opened by changing the URL.

## gridId

```php
$grid = $factory->create(Article::class, gridId: 'articles');
```

- Allowed are ASCII letters, digits, `_` and `-`. Any other character is an error.
- The id is used as it is in URLs, form names, the session, `#[Permission(gridId: ...)]` and event names.
- Without the argument the id is generated from the route, the entity class and the number of the grid on the page. It stays the same between requests, but give the grid an id of its own if you refer to it anywhere.
- Two grids of one page must not share an id.
- The session keeps the page, the order and the filters of a grid by its id. A grid that belongs to a record, such as the comments of an article, needs an id for each record: `gridId: 'comments-' . $article->getId()`. Otherwise the page of the comments of one article can appear with another article.

## queryExpression and queryParameters

```php
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;

$grid = $factory->create(
    Article::class,
    queryExpression: 'article.status = :status',
    queryParameters: new ArrayCollection([new Parameter('status', 'published')])
);
```

The alias of the entity is its short class name in camel case: `article` for `Article`, `blogPost` for `BlogPost`. The expression is a DQL string or an expression of the Doctrine expression builder.

No other alias exists in the expression. For a condition on an association, use a subquery with aliases of its own, or [`context`](#context):

```php
$grid = $factory->create(
    Article::class,
    queryExpression: 'EXISTS (SELECT a.id FROM App\Entity\Author a WHERE a = article.author AND a.active = true)'
);
```

## context

Use `context` when a grid belongs to something else, such as the articles on the page of an author:

```php
$grid = $factory->create(Article::class, context: ['author' => $author]);
```

- The grid shows only the records with these values.
- A new record receives the values.
- The fields can be neither edited nor filtered.

A key can be a path such as `author.active`; it then restricts the records in the same way. A path that leads through a to-many association, such as `tags.name`, cannot be applied to a new record, so deny `create` in such a grid.

`queryExpression` and `context` can be combined; a record must meet both.

## initialAction and initialParameters

A grid starts with its list. It can start with another action instead:

```php
$grid = $factory->create(Article::class, initialAction: 'create');
```

```php
$grid = $factory->create(
    Article::class,
    initialAction: 'view',
    initialParameters: ['id' => $article->getId()]
);
```

Or with a filter, an order, a page size or a search term:

```php
$grid = $factory->create(
    Article::class,
    initialParameters: [
        'filter' => ['status' => 'draft'],
        'order' => ['publishedAt' => 'desc'],
        'limit' => 50,
    ]
);
```

The parameters are `id`, `page`, `limit`, `order`, `filter` and `search` (`['term' => '...']`), and [your own](./customization.md#action-parameters). The initial filter and order are accepted even if the user may not filter or sort by the field. The user can change or remove them; use `context` or `queryExpression` for a restriction that must stay.

## routePrefix and routeParameters

Both serve the routes of [`#[ActionRoute]`](./attributes.md). `routePrefix` is put before the route name of each attribute, and `routeParameters` are the values for the parameters that the attribute names:

```php
#[ActionRoute(action: 'view', route: 'article_show', parameters: ['section'])]
class Article
{
    // ...
}
```

```php
$grid = $factory->create(
    Article::class,
    routePrefix: 'admin_',
    routeParameters: ['section' => 'news']
);
```

The view button now leads to the route `admin_article_show` with `section` and the `id` of the record. A parameter without a value here is taken from the current route.

## mode

`GridMode::Embedded` is for a template that owns the page around the grid, such as a profile with tabs. The grid leaves out its title, its create button and the header bars of form and view pages, with the buttons in them. The buttons of the rows stay.

```php
use F0ska\AutoGridBundle\Grid\GridMode;

$grid = $factory->create(
    Article::class,
    gridId: 'article-edit',
    initialAction: 'edit',
    initialParameters: ['id' => $article->getId()],
    mode: GridMode::Embedded
);
```

The form of a record has the id `form-{gridId}`, so your page can have its own submit button:

```twig
<button type="submit" form="form-article-edit">Save</button>
```

## customization

An array for your own [extensions](./customization.md). The bundle does not read it.

```php
$grid = $factory->create(Article::class, customization: ['highlight' => 'drafts']);
```

It is `customization` of the [`GridContext`](./customization.md#the-grid-context): `$grid->customization` in PHP and `grid.customization` in Twig.

## Several Grids on One Page

Create all grids first, then return the first response that any of them holds:

```php
namespace App\Controller;

use App\Entity\Article;
use App\Entity\Author;
use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class BlogController extends AbstractController
{
    #[Route('/admin/blog', name: 'admin_blog')]
    public function index(AutoGridFactory $factory): Response
    {
        $articles = $factory->create(Article::class, gridId: 'blog-articles');
        $authors = $factory->create(Author::class, gridId: 'blog-authors');

        return $articles->getResponse()
            ?? $authors->getResponse()
            ?? $this->render('admin/blog.html.twig', ['articles' => $articles, 'authors' => $authors]);
    }
}
```

```twig
{# templates/admin/blog.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
    {{ ag_render(articles) }}
    {{ ag_render(authors) }}
{% endblock %}
```

A request addresses one grid by its id, and only that grid runs the requested action. The other grids show the page on which the user left them. If the record of such a page does not exist any more, the grid shows its initial page; a URL that itself names a missing record still shows an error. A response, such as a redirect or the JSON of an association search, reaches the browser only if the controller returns it; `ag_render()` of a grid that holds a response is an error.

---

[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | **Factory Arguments** | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)
