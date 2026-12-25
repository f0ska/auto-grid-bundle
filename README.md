# AutoGridBundle

AutoGrid turns a Doctrine entity into a complete CRUD interface: a list with filters, sorting and search, and pages to create, edit, view and delete records.

[**Demo**](https://github.com/f0ska/auto-grid-test-bundle) | [**Installation**](./docs/installation.md) | [**Configuration**](./docs/global-configuration.md) | [**Attributes**](./docs/attributes.md) | [**Fields**](./docs/fields.md) | [**Factory Arguments**](./docs/optional-factory-arguments.md) | [**Templates**](./docs/templates.md) | [**Customization**](./docs/customization.md) | [**Migration to 3.0**](./docs/migration.md)

---

## Core Features

*   **CRUD generation**: list, create, edit, view and delete without a form class or a template of your own.
*   **Metadata-driven**: fields, labels, forms and filters come from the Doctrine mapping, and columns with an index can be filtered and sorted at once.
*   **PHP attributes**: configure the grid on the entity itself.
*   **Associations**: show, filter and edit related records; search large tables on the server.
*   **Access control**: permissions by action, field, role and grid, and security voters for single records.
*   **Mass actions, exports and events**: add your own behaviour with a listener.
*   **Two themes**: Bootstrap 5 and Tailwind CSS 4. Every template can be replaced.

---

## Quick Start

1.  **Install the bundle**

    ```bash
    composer require f0ska/auto-grid-bundle
    ```

2.  **Create a grid in your controller**

    ```php
    #[Route('/admin/articles', name: 'admin_articles')]
    public function index(AutoGridFactory $factory): Response
    {
        $grid = $factory->create(Article::class);

        return $grid->getResponse() ?? $this->render('admin/articles.html.twig', ['grid' => $grid]);
    }
    ```

    The grid handles its own requests, such as a submitted form. Always return `getResponse()` if it is not `null`.

3.  **Render it in Twig**

    ```twig
    {{ ag_render(grid) }}
    ```

4.  **Result**

    ![A list of clients with a search form, column filters, sort links, status badges and row buttons](./docs/media/grid.png)

The page needs the CSS and JavaScript of its theme, see [Installation](./docs/installation.md).

---

## Requirements

*   **PHP 8.4+**
*   **Symfony 7.4 LTS or 8.x**
*   **Doctrine ORM 3 and DBAL 4**
*   Entities with a single identifier of any name and type, such as an integer, a string or a UUID. See [supported identifiers](./docs/fields.md#supported-identifiers).

Coming from version 2? Read [Migration to 3.0](./docs/migration.md).

The package also includes a portable agent skill. See [agent skill setup](./docs/installation.md#agent-skill).
