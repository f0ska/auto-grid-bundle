---
name: autogrid
description: Integrate and customize F0ska AutoGridBundle grids in Symfony applications, including entity attributes, controller responses, scoped data, permissions, and Twig themes.
---

# AutoGridBundle

- Use the AutoGrid version that the consuming application has installed.
- Follow the entity, route, service, and template conventions of the consuming application.
- Controller integration, attributes, query constraints, permissions, or embedded grids -> read [usage](references/usage.md).
- Configuration, themes, templates, events, or extension services -> read [customization](references/customization.md).
- Resolve these references relative to this skill directory, including when the directory was copied outside `vendor`.
- Code or templates written for version 2 -> read `docs/migration.md` of the installed package.
- Full documentation -> prefer the `README.md` navigator and `docs/` of the installed package in `vendor/f0ska/auto-grid-bundle/`.
- Local documentation unavailable -> use the [public repository README](https://github.com/f0ska/auto-grid-bundle/blob/master/README.md).
- Public repository -> prefer the tag that matches the installed version.
- API needs more detail -> inspect `src/` and `config/services.yaml` of the installed package in `vendor/f0ska/auto-grid-bundle/`.
- Custom Composer vendor directory -> adapt the location of the installed package.
- Create a grid with `F0ska\AutoGridBundle\Factory\AutoGridFactory`.
- Before rendering, return the `getResponse()` of any grid of the page that has one.
- Render a grid in the application's Twig template with `{{ ag_render(grid) }}`.
- Keep data scope in the factory arguments `context` and `queryExpression`.
- Use permission attributes and security voters for authorization.
- Use only classes without `@internal`.
- Verify the changed integration with the application's existing test and console commands when its environment supports them.
- Installation, dependency changes, database writes, deployment, and commits require the authorization of the consuming task.
- This skill grants no execution permissions.
