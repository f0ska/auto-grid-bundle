---
name: autogrid
description: Integrate and customize F0ska AutoGridBundle grids in Symfony applications, including entity attributes, controller responses, scoped data, permissions, and Twig themes.
---

# AutoGridBundle

- Use the consuming application's installed AutoGrid version and existing entity, route, service, and template conventions.
- For controller integration, attributes, query constraints, permissions, or embedded grids, read [usage](references/usage.md).
- For configuration, themes, templates, events, or extension services, read [customization](references/customization.md).
- Code or templates written for version 2 → read `docs/migration.md` of the installed package; class names, extension interfaces and template variables differ in version 3.
- Resolve these references relative to this skill directory, including when the directory was copied outside `vendor`.
- For full documentation, prefer the installed package's `vendor/f0ska/auto-grid-bundle/README.md` navigator and `docs/`; adapt the location for a custom Composer vendor directory.
- If local documentation is unavailable, use the [public repository README](https://github.com/f0ska/auto-grid-bundle/blob/master/README.md); prefer the installed version's matching tag, since `master` documentation may differ.
- When an API needs more detail, inspect the installed package at `vendor/f0ska/auto-grid-bundle/src/` and its `config/services.yaml`; adapt the location for a custom Composer vendor directory.
- Create a grid with `F0ska\AutoGridBundle\Factory\AutoGridFactory`; return `$grid->getResponse()` when present, of every grid of the page, before rendering the application's Twig template with `{{ ag_render(grid) }}`.
- Keep data scope in the factory arguments `context` and `queryExpression`; use permission attributes and security voters for authorization.
- Use only classes without `@internal`; they are the public API.
- Use the application's existing test and console commands to verify the changed integration when its environment supports them.
- Installation, dependency changes, database writes, deployment, and commits require the consuming task's authorization; loading this skill grants no extra execution permissions.
