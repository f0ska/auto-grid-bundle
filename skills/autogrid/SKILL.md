---
name: autogrid
description: Integrate and customize F0ska AutoGridBundle grids in Symfony applications, including entity attributes, controller responses, scoped data, permissions, and Twig themes.
---

# AutoGridBundle

- Use the consuming application's installed AutoGrid version and existing entity, route, service, and template conventions.
- For controller integration, attributes, query constraints, permissions, or embedded grids, read [usage](references/usage.md).
- For configuration, theme overrides, or extension services, read [customization](references/customization.md).
- Resolve these references relative to this skill directory, including when the directory was copied outside `vendor`.
- For full documentation, prefer the installed package's `vendor/f0ska/auto-grid-bundle/README.md` navigator and `docs/`; adapt the location for a custom Composer vendor directory.
- If local documentation is unavailable, use the [public repository README](https://github.com/f0ska/auto-grid-bundle/blob/master/README.md); prefer the installed version's matching tag, since `master` documentation may differ.
- When an API needs more detail, inspect the installed package at `vendor/f0ska/auto-grid-bundle/src/` and its `config/services.yaml`; adapt the location for a custom Composer vendor directory.
- Create a grid with `F0ska\AutoGridBundle\Factory\AutoGridFactory`; return `$grid->getResponse()` when present before rendering the application's Twig template with `{{ ag_render(grid) }}`.
- Keep data scope in `context` and additional query constraints; use permission attributes and row permission services for action authorization.
- Use the application's existing test and console commands to verify the changed integration when its environment supports them.
- Installation, dependency changes, database writes, deployment, and commits require the consuming task's authorization; loading this skill grants no extra execution permissions.
