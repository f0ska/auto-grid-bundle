[Home](../README.md) | [Installation](./installation.md) | **Configuration** | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)

# Global Configuration

All settings are optional. To change one, create `config/packages/f0ska_auto_grid.yaml` with the keys that you need.

## Default Configuration Reference

```yaml
# config/packages/f0ska_auto_grid.yaml
f0ska_auto_grid:

    # --- Templates ---
    template:
        theme: '@F0skaAutoGrid/bootstrap_5'      # Or '@F0skaAutoGrid/tailwind', or a directory of your own.
        base: 'base.html.twig'                   # Frame around every page of a grid, inside the theme.
        icons: '@F0skaAutoGrid/_icons.html.twig' # Macros of the icons.
        form_themes:                             # For Tailwind: '@F0skaAutoGrid/tailwind/form/layout.html.twig'.
            - 'bootstrap_5_layout.html.twig'

        # Pages
        action:
            grid: 'action/grid.html.twig'
            form: 'action/form.html.twig'
            view: 'action/view.html.twig'
            error: 'action/error.html.twig'

        # Values in a cell and on the page of a record
        field:
            text: 'field/text.html.twig'
            date: 'field/date.html.twig'
            choice: 'field/choice.html.twig'
            boolean: 'field/boolean.html.twig'
            simple_array: 'field/array.html.twig'
            json: 'field/json.html.twig'
            ascii_string: 'field/ascii.html.twig'
            binary: 'field/binary.html.twig'

        # Groups of fields
        fieldset:
            view: 'fieldset/view.html.twig'
            form: 'fieldset/form.html.twig'

        # Form fields
        form:
            association_search: 'form/association_search.html.twig'

        # Parts of the list
        grid:
            advanced_filter: 'grid/advanced_filter.html.twig'
            advanced_filter_fields: 'grid/advanced_filter_fields.html.twig'
            colgroup: 'grid/colgroup.html.twig'
            column_header: 'grid/column_header.html.twig'
            column_header_action: 'grid/column_header_action.html.twig'
            column_header_filter: 'grid/column_header_filter.html.twig'
            column_header_massaction: 'grid/column_header_massaction.html.twig'
            column_header_sort: 'grid/column_header_sort.html.twig'
            column_value: 'grid/column_value.html.twig'
            column_value_action: 'grid/column_value_action.html.twig'
            column_value_massaction: 'grid/column_value_massaction.html.twig'
            grid_number_per_page: 'grid/grid_number_per_page.html.twig'
            grid_pagination: 'grid/grid_pagination.html.twig'
            row_class: 'grid/row_class.html.twig'
            search: 'grid/search.html.twig'

    # --- Display ---
    view:
        friendly_id: 'autogrid'       # Id, class and link fragment of the element around a grid.
        show_entity_title: true       # Show a title made from the class name if the entity has no #[Title].
        field_formats:
            date: 'Y-m-d'
            time: 'H:i'
            datetime: 'Y-m-d H:i'
            interval: '%%Yy, %%mm, %%dd'

    # --- List ---
    grid:
        truncate_text: 55             # Maximum length of a text in a cell; 0 shows the whole text.
        pagination_limits: [10, 50, 100]

    # --- Buttons ---
    buttons:
        view: { display_in_grid: true, display_in_edit: true }
        edit: { display_in_grid: true, display_in_view: true }
        delete: { display_in_grid: true, display_in_view: true, display_in_edit: true }

    # --- URL parameters ---
    request:
        single_parameter_mode: false  # Put the whole state of a grid into one encoded parameter.
        single_parameter_code: '_ag'
        parameter_codes:
            id: 'agId'
            action: 'agAction'
            params: 'agParams'

    # --- Session ---
    session:
        store_navigation: true        # Remember page, filter and order of a grid until the user returns.

    # --- Forms ---
    form:
        default_boolean_as_select: false # Use a select box for booleans.
        default_date_filter_range: true  # Filter dates and times by "from" and "to".
        relation_label_candidates: [title, label, name, code, subject, model, sku]
```

Notes:

- A template path that starts with `@` is used as it is. Any other path is looked up inside the theme, so `grid/search.html.twig` is `@F0skaAutoGrid/bootstrap_5/grid/search.html.twig` in the default theme.
- `pagination_limits`: the first number is the default page size.
- `relation_label_candidates`: the label of an associated entity is its first field whose name contains one of these words, tried in this order. See [labels of associations](./fields.md#labels).

## Route Defaults

Two settings can differ by route. Set them as defaults of the route:

- `_autogrid_theme` replaces `template.theme`.
- `_autogrid_form_themes` replaces `template.form_themes`.

See [choosing a theme](./templates.md#choose-a-theme) for an example.

---

[Home](../README.md) | [Installation](./installation.md) | **Configuration** | [Attributes](./attributes.md) | [Fields](./fields.md) | [Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md) | [Migration to 3.0](./migration.md)
