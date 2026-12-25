[Home](../README.md) | **Installation** | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)

# Installation

```bash
composer require f0ska/auto-grid-bundle
```

Symfony Flex registers the bundle. Without Flex, add it to `config/bundles.php`:

```php
return [
    // ...
    F0ska\AutoGridBundle\F0skaAutoGridBundle::class => ['all' => true],
];
```

## First Grid

Any Doctrine entity works without an attribute of the bundle. Take an entity `App\Entity\Article` and create a grid in a controller:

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
{# templates/admin/articles.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
    {{ ag_render(grid) }}
{% endblock %}
```

The route has no further parameters and needs no other controller: forms, filters, mass actions and exports of the grid come back to this route.

`getResponse()` returns what the browser must receive instead of the page, such as the redirect after a form was saved. `ag_render()` fails with an error if you forget to return it. See [several grids on one page](./optional-factory-arguments.md#several-grids-on-one-page) for a controller with more than one grid.

Next steps: [configure the entity with attributes](./attributes.md), [see what each kind of field supports](./fields.md).

## Bootstrap 5

Bootstrap 5 is the default theme. The page needs the style sheet and the JavaScript bundle of Bootstrap; icons are part of the templates. If your project does not include Bootstrap yet, add it to `base.html.twig`:

```html
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js" defer></script>
```

## Tailwind CSS

The second theme needs Tailwind CSS 4 and nothing else: no plugin, no component library and no JavaScript.

1.  Choose the theme and its form theme:

    ```yaml
    # config/packages/f0ska_auto_grid.yaml
    f0ska_auto_grid:
        template:
            theme: '@F0skaAutoGrid/tailwind'
            form_themes: ['@F0skaAutoGrid/tailwind/form/layout.html.twig']
    ```

2.  Tailwind generates only the classes that it finds, and it does not look into `vendor/`. Name the templates of the theme in your style sheet, with a path relative to that file:

    ```css
    /* assets/styles/app.css */
    @import "tailwindcss";
    @source "../../vendor/f0ska/auto-grid-bundle/templates/tailwind";
    ```

3.  Classes that you use in attributes, such as `#[HtmlClass]` or `#[ColumnHtmlClass]`, must be found as well. Add the directory of your entities if your setup does not scan it:

    ```css
    @source "../../src/Entity";
    ```

The theme has no dark mode. Its menus open next to their buttons in browsers with CSS anchor positioning, and in the middle of the window in other browsers.

## Published Asset

One feature has a script of its own: [association search](./fields.md#association-search). Publish the assets of the bundle if you use it:

```bash
php bin/console assets:install
```

Symfony Flex projects run this command after `composer install` already. The templates load `bundles/f0skaautogrid/association-search.js` themselves; you do not have to include it. Without the script, the field is a plain select box with only the selected records.

## Agent Skill

The package includes `skills/autogrid/SKILL.md` and its local references. Plain Composer installation delivers these files; it does not make an agent load them automatically.

- **Manual use:** point your agent at `vendor/f0ska/auto-grid-bundle/skills/autogrid/SKILL.md`, or copy the entire `autogrid` directory into its skill directory. Keep `references/` alongside `SKILL.md`.
- **Composer plugin discovery:** the package declares `extra.ai-agent-skill`. Consumers using [netresearch/composer-agent-skill-plugin](https://github.com/netresearch/composer-agent-skill-plugin) can discover it through that plugin. Install and allow the plugin in the consuming project only after reviewing its trust and configuration requirements.
- **Symfony AI Mate:** the package declares `extra.ai-mate.skills: ["skills"]`. A consuming application's Mate extension discovery can copy the `autogrid` child directory, including its references. Follow [Mate extension setup](https://symfony.com/doc/current/ai/components/mate/creating-extensions.html) and [Mate skills configuration](https://symfony.com/doc/current/ai/components/mate/skills.html); Mate is optional and is not a bundle runtime dependency.

The skill covers integration and customization of the installed bundle. It does not authorize dependency installation, deployment, database writes, or commits.

---

[Home](../README.md) | **Installation** | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)
