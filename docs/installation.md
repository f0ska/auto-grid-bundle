[Home](../README.md) | **Installation** | [Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Optional Factory Arguments](./optional-factory-arguments.md) | [Templates](./templates.md) | [Customization](./customization.md)

# Installation

Install the bundle using Composer:

```bash
composer require f0ska/auto-grid-bundle
```

## Basic Setup

### 1. Bundle Registration
If you are using Symfony Flex, the bundle will be registered automatically.
If not, add it to your `config/bundles.php`:

```php
return [
    // ...
    F0ska\AutoGridBundle\F0skaAutoGridBundle::class => ['all' => true],
];
```

### 2. Assets (Bootstrap 5)
AutoGrid uses Bootstrap 5 and Bootstrap Icons for its default UI. 
If your project doesn't already include them, you can add them via CDN or Webpack Encore.

```html
<!-- In your base.html.twig -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
```

### 3. Usage
You're ready! Start creating grids in your controllers.

```php
public function list(AutoGridFactory $factory): Response
{
    $grid = $factory->create(User::class);
    return $grid->getResponse() ?? $this->render('admin/user.html.twig', ['grid' => $grid]);
}
```

## Agent skill

The package includes `skills/autogrid/SKILL.md` and its local references. Plain Composer installation delivers these files; it does not make an agent load them automatically.

- **Manual use:** point your agent at `vendor/f0ska/auto-grid-bundle/skills/autogrid/SKILL.md`, or copy the entire `autogrid` directory into its skill directory. Keep `references/` alongside `SKILL.md`.
- **Composer plugin discovery:** the package declares `extra.ai-agent-skill`. Consumers using [netresearch/composer-agent-skill-plugin](https://github.com/netresearch/composer-agent-skill-plugin) can discover it through that plugin. Install and allow the plugin in the consuming project only after reviewing its trust and configuration requirements.
- **Symfony AI Mate:** the package declares `extra.ai-mate.skills: ["skills"]`. A consuming application's Mate extension discovery can copy the `autogrid` child directory, including its references. Follow [Mate extension setup](https://symfony.com/doc/current/ai/components/mate/creating-extensions.html) and [Mate skills configuration](https://symfony.com/doc/current/ai/components/mate/skills.html); Mate is optional and is not a bundle runtime dependency.

The skill covers integration and customization of the installed bundle. It does not authorize dependency installation, deployment, database writes, or commits.

---

[Configuration](./global-configuration.md) | [Attributes](./attributes.md) | [Customization](./customization.md)
