# Configuration and templates

```yaml
# config/packages/f0ska_auto_grid.yaml
f0ska_auto_grid:
    template:
        theme: '@F0skaAutoGrid/bootstrap_5'
        base: 'base.html.twig'
        form_themes: ['bootstrap_5_layout.html.twig']
        grid:
            search: 'grid/search.html.twig'
```

- Quote YAML values beginning with `@`; use a single `@` for a Twig namespace in bundle configuration.
- Symfony service-reference escaping with `@@` applies to service-definition values; it does not unescape this extension's theme configuration.
- Override bundled files under `templates/bundles/F0skaAutoGridBundle/`, preserving their relative paths.
- Route defaults `_autogrid_theme` and `_autogrid_form_themes` override the global theme and form themes.
- A route theme such as `autogrid/custom_theme` uses the application's normal `templates/` directory; create the referenced theme templates there.
- Configuration template paths beginning with `@` are used as full namespaced names; other paths are appended to the selected theme, so `grid/search.html.twig` becomes `@F0skaAutoGrid/bootstrap_5/grid/search.html.twig` under the default theme.
- Entity `Template` attributes use complete template paths; their paths are not automatically prefixed with the theme.

```php
use F0ska\AutoGridBundle\Attribute\Entity\Template;
use F0ska\AutoGridBundle\ValueObject\TemplateArea;

#[Template(
    area: TemplateArea::ACTION_GRID,
    templatePath: 'admin/article/custom_grid.html.twig'
)]
class Article { /* Keep the existing Doctrine mapping and fields. */ }
```

- For a property template, import `F0ska\AutoGridBundle\Attribute\EntityField\ViewTemplate` and use `#[ViewTemplate('admin/article/_title.html.twig')]`.
- Follow the installed template's variables and blocks when replacing markup.

## Extension services

- Implement the installed interface before registering its service; Symfony autoconfiguration adds the listed tags when enabled.

| Purpose | Interface under `F0ska\AutoGridBundle\` | Service tag |
| --- | --- | --- |
| Filter condition | `Condition\FilterConditionInterface` | `autogrid.filter_condition` |
| Search | `Search\SearchServiceInterface` | `autogrid.search_service` |
| Field rendering | `View\ViewServiceInterface` | `autogrid.view_service` |
| Row authorization | `RowActionPermission\RowActionPermissionInterface` | `autogrid.row_action_permission` |
| Action | `Action\ActionInterface` | `autogrid.action` |
| Action parameter | `ActionParameter\ActionParameterInterface` | `autogrid.action.parameter` |
| Prepared grid adjustment | `Customization\CustomizationInterface` | `autogrid.customization` |

- Select custom filter conditions with `EntityField\Filterable(condition: MyCondition::class)`; for multi-field expression composition also implement `Condition\FilterExpressionConditionInterface`.
- Select search services with `Entity\Searchable(fields: ['title'], service: MySearchService::class)` and field renderers with `EntityField\ViewService(MyViewService::class)`; attribute namespaces are relative to `F0ska\AutoGridBundle\Attribute\`.
- Customizations receive the prepared grid context and view state before rendering or action-specific database work; every registered customization runs for every grid.
- Pass extension data through the factory's `customization` array and read it from the provided parameters; use attributes/configuration/factory options for earlier structural changes.

```php
namespace App\AutoGrid;

use F0ska\AutoGridBundle\Customization\CustomizationInterface;
use F0ska\AutoGridBundle\Model\AutoGrid;
use F0ska\AutoGridBundle\Model\Parameters;

final class ArticleCustomization implements CustomizationInterface
{
    public function execute(AutoGrid $autoGrid, Parameters $parameters): void
    {
        // Adjust the prepared state required by the application.
    }
}
```

```yaml
# config/services.yaml (when autoconfiguration is disabled)
services:
    App\AutoGrid\ArticleCustomization:
        tags: ['autogrid.customization']
```
