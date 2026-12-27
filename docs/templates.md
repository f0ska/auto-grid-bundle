[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | **Templates** | [Customization](./customization.md) | [Migration to 3.0](./migration.md)

# Templates

Every part of a grid has a template that you can replace: for the whole application, for a route, for an entity or for a field.

| You want to change | Use |
| :--- | :--- |
| One value | [`#[ViewTemplate]`](#template-of-a-value) |
| One area for one entity | [`#[Template]`](#one-area-for-one-entity) |
| One area everywhere | [Configuration or an override of the bundle](#one-area-everywhere) |
| The whole look | [A theme](#a-theme-of-your-own) |

## Choose a Theme

| Theme | Setting | Form theme |
| :--- | :--- | :--- |
| Bootstrap 5 (default) | `@F0skaAutoGrid/bootstrap_5` | `bootstrap_5_layout.html.twig` |
| Tailwind CSS 4 | `@F0skaAutoGrid/tailwind` | `@F0skaAutoGrid/tailwind/form/layout.html.twig` |

Set both in the [configuration](./global-configuration.md), or for one route:

```php
#[Route('/admin/articles', name: 'admin_articles', defaults: [
    '_autogrid_theme' => '@F0skaAutoGrid/tailwind',
    '_autogrid_form_themes' => ['@F0skaAutoGrid/tailwind/form/layout.html.twig'],
])]
```

[Installation](./installation.md#tailwind-css) describes the CSS that each theme needs.

- A grid takes the width of its parent. A parent that takes its width from its content, such as a flex item that does not grow, needs a width or `flex-grow`; otherwise the table is only as wide as the title of the grid.
- Bootstrap scrolls smoothly, and Turbo interrupts that when a link leads to a grid, so the page can stop in the middle of the table. With Turbo, add `:root { scroll-behavior: auto; }` to your CSS.

## Template of a Value

```php
#[ViewTemplate('admin/article/_status.html.twig')]
private string $status = 'draft';
```

```twig
{# templates/admin/article/_status.html.twig #}
<span class="badge {{ value == 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ labels|first }}</span>
```

| Variable | Content |
| :--- | :--- |
| `value` | Value of the property |
| `labels`, `values` | Lists of labels and form values of a choice field or an association |
| `size` | Readable size of a binary field |
| `entity` | The record |
| `display` | How to show the field, see below |
| `grid`, `view` | See [variables](#variables) |

A [view service](./customization.md#view-services) decides which variables the template receives besides `display`, `entity`, `grid` and `view`. `display` has `field` (its definition), `isInline` (`true` in a cell, `false` on the page of a record), `truncate`, `format`, `prefix` and `suffix`.

A link that filters the grid by a tag:

```twig
{# templates/admin/article/_tags.html.twig #}
{% for id in values %}
    <a href="{{ ag_url(grid, 'grid', {filter: {tags: id}}) }}">{{ labels[loop.index0] }}</a>
{% endfor %}
```

## One Area for One Entity

```php
use F0ska\AutoGridBundle\View\TemplateArea;

#[Template(TemplateArea::GRID_ROW_CLASS, 'admin/article/row_class.html.twig')]
#[Template(TemplateArea::ACTION_GRID, 'admin/article/grid.html.twig')]
class Article
{
    // ...
}
```

```twig
{# templates/admin/article/row_class.html.twig #}
{{ entity.status == 'draft' ? 'table-warning' : '' }}
```

To change only a part of an area, extend the template of the theme and replace a [block](#blocks):

```twig
{# templates/admin/article/grid.html.twig #}
{% extends view.theme ~ '/action/grid.html.twig' %}

{% block autogrid_grid_body_empty %}
    <tr><td colspan="{{ view.columnCount }}">There are no articles yet.</td></tr>
{% endblock %}
```

Extend `view.theme ~ '/...'` and not `ag_template('action.grid')`: the function returns the template of the entity, so the template would extend itself.

`TemplateArea::BEFORE` and `TemplateArea::AFTER` are empty places above and below the content of the grid.

## One Area Everywhere

Set the key of the area in the [configuration](./global-configuration.md):

```yaml
f0ska_auto_grid:
    template:
        grid:
            search: '@App/autogrid/search.html.twig'
```

A path without a leading `@` is looked up inside the theme. `@App` is a Twig namespace that your application must define, for example with `twig.paths`.

Or put a file with the same path into `templates/bundles/F0skaAutoGridBundle/`, for example `templates/bundles/F0skaAutoGridBundle/bootstrap_5/grid/search.html.twig`. Extend the original with an exclamation mark:

```twig
{# templates/bundles/F0skaAutoGridBundle/bootstrap_5/field/boolean.html.twig #}
{% extends '@!F0skaAutoGrid/bootstrap_5/field/boolean.html.twig' %}
```

## A Theme of Your Own

A theme is a complete directory. Copy `templates/bootstrap_5` or `templates/tailwind` of the bundle into your application, for example to `templates/autogrid`, change it, and set `template.theme: 'autogrid'`.

```text
bootstrap_5/
├── action/    # Pages: list, form, record, error
├── field/     # Values
├── fieldset/  # Groups of fields
├── form/      # Form theme and association search
├── grid/      # Parts of the list
└── base.html.twig
```

`form/association_search.html.twig` belongs to a script: keep its element `autogrid-association-search`, its `data-part` names and its `<template>` elements. The classes and the elements around them are free.

## Areas

Each area has a key in the configuration below `template`, and a constant of `F0ska\AutoGridBundle\View\TemplateArea` for `#[Template]` and `ag_template()`. The constant is the key in capitals: `grid.column_value` is `TemplateArea::GRID_COLUMN_VALUE`.

- `action.grid`, `action.form`, `action.view`, `action.error`
- `field.text`, `field.date`, `field.choice`, `field.boolean`, `field.simple_array`, `field.json`, `field.ascii_string`, `field.binary`
- `fieldset.view`, `fieldset.form`
- `form.association_search`
- `grid.advanced_filter`, `grid.advanced_filter_fields`, `grid.colgroup`, `grid.column_header`, `grid.column_header_action`, `grid.column_header_filter`, `grid.column_header_massaction`, `grid.column_header_sort`, `grid.column_value`, `grid.column_value_action`, `grid.column_value_massaction`, `grid.row_class`, `grid.search`
- `grid.grid_number_per_page`, `grid.grid_pagination` with the constants `GRID_NUMBER_PER_PAGE` and `GRID_PAGINATION`
- `base`, `icons`
- `before`, `after`: only for `#[Template]`

## Variables

| Variable | Where | Content |
| :--- | :--- | :--- |
| `grid` | everywhere | [`GridContext`](./customization.md#the-grid-context): `id`, `action`, `title`, `state`, `fields`, `definition`, `customization`, `message` |
| `view` | everywhere | `GridView`: what the page shows |
| `rows` | list | Records of the page |
| `entity` | rows, form and view pages | The record |
| `form` | form page | The form view |

`view` has among others `theme`, `formThemes`, `isEmbedded`, `fields`, `fieldsets`, `otherFields`, `buttons`, `pagination`, `columnCount`, `hasActionColumn`, `deleteForm`, `massForm`, `exportForm`, `searchForm` and `advancedFilterForm`. A form is `null` if it is not available.

## Functions and Filters

| Name | Result |
| :--- | :--- |
| `ag_render(autoGrid)` | The HTML of a grid; the argument is the object that the factory returned |
| `ag_url(grid, action, parameters)` | URL of an action; `parameters` change the present state, and `null` removes a value |
| `ag_granted(grid, action, entity)` | Whether the user may use the action, for a record if one is given |
| `ag_id(grid, entity)` | Identifier of the record as text |
| `ag_template(area)` | Template of an area |
| `ag_column_class(field, area, default)` | CSS classes of a column; `area` is `'column'`, `'header'` or `'value'` |
| <code>field&#124;ag_prepare(entity)</code> | `template` and `variables` of a value |
| <code>text&#124;ag_truncate(length)</code> | Shortened text; `0` keeps the whole text |
| <code>value&#124;ag_to_int</code> | Integer |

`grid` is a variable of every template of a grid.

```twig
<a href="{{ ag_url(grid, 'grid', {filter: {status: 'draft'}, search: null}) }}">Drafts</a>

{% if ag_granted(grid, 'edit', entity) %}
    <a href="{{ ag_url(grid, 'edit', {id: ag_id(grid, entity)}) }}">Edit</a>
{% endif %}
```

## Icons

The icons are macros of the template of the area `icons`:

```twig
{% import ag_template('icons') as ag_icons %}
{{ ag_icons.edit() }}
```

They have the size of the text. The variable `ag_icon_style` replaces their inline style:

```twig
{% set ag_icon_style = 'width: 1.5em; height: 1.5em;' %}
{% import ag_template('icons') as ag_icons %}
{{ ag_icons.edit() }}
```

## Blocks

Both themes have the same blocks.

### `base.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_header` | Title |
| `autogrid_before`, `autogrid_after` | Templates of the areas `before` and `after` |
| `autogrid` | The page |
| `autogrid_delete_form` | Form that the delete buttons submit |

### `action/grid.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_header`, `autogrid_grid_footer` | Head and foot of the table |
| `autogrid_grid_body` | Body of the table |
| `autogrid_grid_row` | One row |
| `autogrid_grid_body_empty` | Row that is shown if there are no records |

### `action/form.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_form_header` | Header bar |
| `autogrid_form_header_back_button`, `autogrid_form_header_view_button`, `autogrid_form_header_title`, `autogrid_form_header_submit_button`, `autogrid_form_header_delete_button` | Its parts |
| `autogrid_form_body` | Area below the header bar |
| `autogrid_form_form` | The form |

### `action/view.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_view_header` | Header bar |
| `autogrid_view_header_back_button`, `autogrid_view_header_title`, `autogrid_view_header_edit_button`, `autogrid_view_header_delete_button` | Its parts |
| `autogrid_view_body` | All fields |
| `autogrid_view_body_row`, `autogrid_view_body_row_label`, `autogrid_view_body_row_value` | One field |

### `action/error.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_error_content` | Message |

### `grid/column_header.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_column_header_cell` | Head of a column |
| `autogrid_grid_column_header_label`, `autogrid_grid_column_header_sort`, `autogrid_grid_column_header_filter` | Its parts |

### `grid/column_header_sort.html.twig` and `grid/column_header_filter.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_column_header_sort` | Sort link |
| `autogrid_grid_column_header_sort_none`, `autogrid_grid_column_header_sort_asc`, `autogrid_grid_column_header_sort_desc` | Its three states |
| `autogrid_grid_column_header_filter` | Filter of a column |
| `autogrid_grid_column_header_filter_icon`, `autogrid_grid_column_header_filter_dropdown`, `autogrid_grid_column_header_filter_form_fields`, `autogrid_grid_column_header_filter_buttons` | Its parts |

### `grid/column_header_action.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_header_action_clear_filter`, `autogrid_grid_header_action_advanced_filter`, `autogrid_grid_header_action_export`, `autogrid_grid_header_action_create` | Buttons above the row buttons |
| `autogrid_grid_header_custom_action` | Empty place for your own buttons |

### `grid/column_value.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_column_value_cell` | Cell |
| `autogrid_grid_column_value_content` | Value |

### `grid/column_value_action.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_row_action_view`, `autogrid_grid_row_action_edit`, `autogrid_grid_row_action_delete` | Buttons of a row |
| `autogrid_grid_row_custom_action` | Empty place for your own buttons, see [custom actions](./customization.md#custom-actions) |

### `grid/column_header_massaction.html.twig` and `grid/column_value_massaction.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_column_header_massaction` | Head of the column with check boxes |
| `autogrid_grid_column_header_massaction_dropdown`, `autogrid_grid_column_header_massaction_choices`, `autogrid_grid_column_header_massaction_select_all` | Its parts |
| `autogrid_grid_column_value_massaction`, `autogrid_grid_column_value_massaction_checkbox` | Cell and check box |

### `grid/advanced_filter.html.twig` and `grid/advanced_filter_fields.html.twig`

| Block | Content |
| :--- | :--- |
| `autogrid_grid_advanced_filter_inline`, `autogrid_grid_advanced_filter_inline_form` | Filter above the list |
| `autogrid_grid_advanced_filter_modal` | Filter in a dialog |
| `autogrid_grid_advanced_filter_dialog`, `autogrid_grid_advanced_filter_content`, `autogrid_grid_advanced_filter_header`, `autogrid_grid_advanced_filter_body`, `autogrid_grid_advanced_filter_form`, `autogrid_grid_advanced_filter_footer`, `autogrid_grid_advanced_filter_submit_button`, `autogrid_grid_advanced_filter_reset_button` | Parts of the dialog |
| `autogrid_grid_advanced_filter_fields`, `autogrid_grid_advanced_filter_field` | The filter fields |

### Other Templates

| Template | Blocks |
| :--- | :--- |
| `grid/colgroup.html.twig` | `autogrid_grid_colgroup` |
| `grid/grid_pagination.html.twig` | `autogrid_grid_pagination`, `autogrid_grid_pagination_page`, `autogrid_grid_pagination_page_active`, `autogrid_grid_pagination_gap` |
| `grid/grid_number_per_page.html.twig` | `autogrid_grid_limit`, `autogrid_grid_limit_active`, `autogrid_grid_limit_button` |
| `grid/search.html.twig`, `grid/row_class.html.twig` | none; replace the whole template |
| `fieldset/form.html.twig` | `autogrid_fieldset_form_card`, `autogrid_fieldset_form_header`, `autogrid_fieldset_form_body`, `autogrid_fieldset_form_no_fieldset` |
| `fieldset/view.html.twig` | `autogrid_fieldset_view_card`, `autogrid_fieldset_view_header`, `autogrid_fieldset_view_body`, `autogrid_fieldset_view_no_fieldset` |
| `field/*.html.twig` | `autogrid_field_text_content`, `autogrid_field_date_content`, `autogrid_field_choice_content`, `autogrid_field_boolean_content`, `autogrid_field_array_content`, `autogrid_field_json_content`, `autogrid_field_ascii_content`, `autogrid_field_binary_content` |
| `form/association_search.html.twig` | `autogrid_association_search_widget` |

A template that another one includes is an area of its own: to change the content of a cell, replace `grid.column_value` and not a block of `action/grid.html.twig`.

---

[Home](../README.md) | [Installation](./installation.md) | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | **Templates** | [Customization](./customization.md) | [Migration to 3.0](./migration.md)
