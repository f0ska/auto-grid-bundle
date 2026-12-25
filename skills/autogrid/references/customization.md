# Configuration, templates and extensions

## Themes

```yaml
# config/packages/f0ska_auto_grid.yaml
f0ska_auto_grid:
    template:
        theme: '@F0skaAutoGrid/tailwind'
        form_themes: ['@F0skaAutoGrid/tailwind/form/layout.html.twig']
```

- The default is `@F0skaAutoGrid/bootstrap_5` with `bootstrap_5_layout.html.twig`.
- Tailwind CSS 4 -> add `@source "../../vendor/f0ska/auto-grid-bundle/templates/tailwind";` to the application's style sheet.
- The path of `@source` is relative to the style sheet.
- Tailwind CSS 4 -> also add a `@source` for each directory whose PHP attributes contain CSS classes.
- Route default `_autogrid_theme` overrides the global theme.
- Route default `_autogrid_form_themes` overrides the global form themes.
- A grid takes the width of its parent -> give a parent that takes its width from its content, such as a flex item, a width or `flex-grow`.
- Bootstrap together with Turbo -> add `:root { scroll-behavior: auto; }` to the application's CSS; otherwise paging and sorting can stop in the middle of the table.
- Wide table whose row buttons must stay in view -> use the sticky `actionColumnHeader` and `actionColumnValue` classes from `HtmlClass` in `docs/attributes.md` of the installed package.
- Quote YAML values beginning with `@`.
- Use a single `@` for a Twig namespace in bundle configuration.
- A theme such as `autogrid` is a complete directory in the application's `templates/`.

## Templates

- A configured template path beginning with `@` is used as it is.
- Any other configured template path is appended to the selected theme: `grid/search.html.twig` -> `@F0skaAutoGrid/bootstrap_5/grid/search.html.twig` under the default theme.
- Override bundled files under `templates/bundles/F0skaAutoGridBundle/`.
- Preserve the relative path of an overridden file, such as `bootstrap_5/grid/search.html.twig`.
- Use complete template paths in entity `Template` attributes; the theme is not prepended.

```php
use F0ska\AutoGridBundle\Attribute\Entity\Template;
use F0ska\AutoGridBundle\View\TemplateArea;

#[Template(
    area: TemplateArea::GRID_COLUMN_VALUE_ACTION,
    templatePath: 'admin/article/row_actions.html.twig'
)]
class Article { /* Keep the existing Doctrine mapping and fields. */ }
```

```twig
{# templates/admin/article/row_actions.html.twig #}
{% extends view.theme ~ '/grid/column_value_action.html.twig' %}
{% block autogrid_grid_row_custom_action %}
    {% if ag_granted(grid, 'publish', entity) %}
        <a href="{{ ag_url(grid, 'publish', {id: ag_id(grid, entity)}) }}">Publish</a>
    {% endif %}
{% endblock %}
```

- The link of the example leads to an action that shows a page with a form.
- Action that changes data at once -> use a POST form with a CSRF token instead of a link, as in "An Action Without a Page" in `docs/customization.md` of the installed package.
- Extend `view.theme ~ '/...'` in a `Template` override, not `ag_template()` of the same area.
- Templates receive `grid` (`GridContext`) and `view` (`GridView`) besides `rows`, `entity` and `form`.
- Use `ag_id(grid, entity)` instead of a property for identifiers.
- Property template -> use `#[ViewTemplate('admin/article/_title.html.twig')]` from `F0ska\AutoGridBundle\Attribute\EntityField\ViewTemplate`.
- A property template receives `value` and `display`.
- A property template of a choice or an association also receives `labels` and `values`.

## Extension services

- Implement the installed interface before registering its service.
- Symfony autoconfiguration adds the listed tags when enabled.

| Purpose | Interface under `F0ska\AutoGridBundle\` | Service tag |
| --- | --- | --- |
| Filter condition | `Query\Filter\FilterConditionInterface` | `autogrid.filter_condition` |
| Search | `Query\Search\SearchInterface` | `autogrid.search_service` |
| Field rendering | `View\ViewServiceInterface` | `autogrid.view_service` |
| Action | `Action\ActionInterface` | `autogrid.action` |
| Action parameter | `Request\ActionParameterInterface` | `autogrid.action.parameter` |

- An action and an action parameter need a code: `#[AsTaggedItem(index: 'publish')]` or the tag attribute `key`.
- The attribute namespaces below are relative to `F0ska\AutoGridBundle\Attribute\`.
- Select a custom filter condition with `EntityField\Filterable(condition: MyCondition::class)`.
- Select a search service with `Entity\Searchable(fields: ['title'], service: MySearch::class)`.
- Select a field renderer with `EntityField\ViewService(MyViewService::class)`.
- In conditions and search services use `$builder->resolvePath()`, `bind()`, `like()` and `createAlias()` of `Query\RecordQueryBuilder`, never fixed aliases or parameter names.
- In conditions and search services change nothing but the builder.
- An order of a search service precedes the order of the grid.
- Order in a search service only by fields of the entity and to-one paths of `resolvePath()`.
- Return a `Response` or an `Action\ActionTemplate` from an action.
- Build URLs with `Request\GridUrlGenerator::generate($grid, $action, $parameters)`.

## Events

- Event classes are in `F0ska\AutoGridBundle\Event\`.
- Listener of one grid -> append `.{gridId}` to the event name.
- Listener of one action of `MassEvent` or `ExportEvent` -> append `.{code}` to the event name.
- Change the grid only in a listener of `CustomizeEvent`.
- `getGrid()` of the other events is read-only.

```php
namespace App\EventListener;

use F0ska\AutoGridBundle\Event\CustomizeEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: CustomizeEvent::EVENT_NAME . '.archive')]
final class CustomizeArchive
{
    public function __invoke(CustomizeEvent $event): void
    {
        $event->setGrid($event->getGrid()->withDefinition(title: 'Archive'));
    }
}
```

- Put a fixed data restriction into the factory's `context` or `queryExpression`.
- A `CustomizeEvent` listener that restricts data only for the action `grid` leaves exports, filter forms, association search and mass actions unrestricted.
- `ExportEvent::getQueryBuilder()` selects the records of the present filter, search and order on all pages.
- `ExportAction(full: true)` -> `ExportEvent::getQueryBuilder()` selects the whole scope.
- Listener of `ExportEvent` -> write a file and call `setRedirectUrl()`.
- `MassEvent::getIds()` has only records in the scope whose row rules allow the action.
- Throw `F0ska\AutoGridBundle\Exception\GridUserMessageException` to show a message instead of the grid.
- Error pages of a grid have the HTTP status 200 -> check their text in tests, not the status.
