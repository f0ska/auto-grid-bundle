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
- Tailwind CSS 4 must scan the theme: add `@source "../../vendor/f0ska/auto-grid-bundle/templates/tailwind";` to the application's style sheet, with a path relative to it, and scan the directories with classes in attributes.
- Route defaults `_autogrid_theme` and `_autogrid_form_themes` override the global theme and form themes.
- Quote YAML values beginning with `@`; use a single `@` for a Twig namespace in bundle configuration.
- A theme such as `autogrid` is a complete directory in the application's `templates/`.

## Templates

- Configuration template paths beginning with `@` are used as they are; other paths are appended to the selected theme, so `grid/search.html.twig` becomes `@F0skaAutoGrid/bootstrap_5/grid/search.html.twig` under the default theme.
- Override bundled files under `templates/bundles/F0skaAutoGridBundle/`, preserving their relative paths, such as `bootstrap_5/grid/search.html.twig`.
- Entity `Template` attributes use complete template paths; their paths are not prefixed with the theme.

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

- Extend `view.theme ~ '/...'` in a `Template` override; `ag_template()` of the same area returns the override itself.
- Templates receive `grid` (`GridContext`) and `view` (`GridView`) besides `rows`, `entity` and `form`; use `ag_id(grid, entity)` instead of a property for identifiers.
- For a property template, import `F0ska\AutoGridBundle\Attribute\EntityField\ViewTemplate` and use `#[ViewTemplate('admin/article/_title.html.twig')]`; it receives `value`, `display`, and `labels`/`values` for choices and associations.

## Extension services

- Implement the installed interface before registering its service; Symfony autoconfiguration adds the listed tags when enabled.

| Purpose | Interface under `F0ska\AutoGridBundle\` | Service tag |
| --- | --- | --- |
| Filter condition | `Query\Filter\FilterConditionInterface` | `autogrid.filter_condition` |
| Search | `Query\Search\SearchInterface` | `autogrid.search_service` |
| Field rendering | `View\ViewServiceInterface` | `autogrid.view_service` |
| Action | `Action\ActionInterface` | `autogrid.action` |
| Action parameter | `Request\ActionParameterInterface` | `autogrid.action.parameter` |

- An action and an action parameter need a code: `#[AsTaggedItem(index: 'publish')]` or the tag attribute `key`.
- Select custom filter conditions with `EntityField\Filterable(condition: MyCondition::class)`, search services with `Entity\Searchable(fields: ['title'], service: MySearch::class)` and field renderers with `EntityField\ViewService(MyViewService::class)`; attribute namespaces are relative to `F0ska\AutoGridBundle\Attribute\`.
- In conditions and search services use `$builder->resolvePath()`, `bind()`, `like()` and `createAlias()` of `Query\RecordQueryBuilder`, never fixed aliases or parameter names; change nothing but the builder.
- An order of a search service precedes the order of the grid and uses only fields of the entity and to-one paths of `resolvePath()`.
- Actions return a `Response` or an `Action\ActionTemplate`; build URLs with `Request\GridUrlGenerator::generate($grid, $action, $parameters)`.

## Events

- Event classes are in `F0ska\AutoGridBundle\Event\`; append `.{gridId}`, or for `MassEvent` and `ExportEvent` also `.{code}`, to the event name to select one grid or action.
- Only `CustomizeEvent` can change the grid; `getGrid()` of the other events is read-only.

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

- Put a fixed data restriction into the factory's `context` or `queryExpression`. A `CustomizeEvent` listener that restricts data only for the action `grid` leaves exports, filter forms, association search and mass actions unrestricted.
- `ExportEvent::getQueryBuilder()` selects the records of the present filter, search and order on all pages, or the whole scope with `ExportAction(full: true)`; write a file and call `setRedirectUrl()`.
- `MassEvent::getIds()` has only records in the scope whose row rules allow the action.
- Throw `F0ska\AutoGridBundle\Exception\GridUserMessageException` to show a message instead of the grid.
