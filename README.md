# EasyAdmin

**Build Symfony admin backends in PHP, by hand or with your AI coding agent.**

[![Latest Stable Version](https://img.shields.io/packagist/v/easycorp/easyadmin-bundle.svg?style=flat-square&label=stable)](https://packagist.org/packages/easycorp/easyadmin-bundle)
[![Total Downloads](https://img.shields.io/packagist/dt/easycorp/easyadmin-bundle.svg?style=flat-square)](https://packagist.org/packages/easycorp/easyadmin-bundle)
[![License](https://img.shields.io/packagist/l/easycorp/easyadmin-bundle.svg?style=flat-square)](LICENSE.md)
[![Build Status](https://img.shields.io/github/actions/workflow/status/EasyCorp/EasyAdminBundle/ci.yaml?style=flat-square)](https://github.com/EasyCorp/EasyAdminBundle/actions)

[Documentation](https://symfony.com/bundles/EasyAdminBundle/current/index.html) •
[AI Agents](https://symfony.com/bundles/EasyAdminBundle/current/ai-coding-agents.html) •
[Demo App](https://github.com/EasyCorp/easyadmin-demo) •
[Video Tutorial](https://symfonycasts.com/screencast/easyadminbundle) •
[EasyAdmin Pro](https://easycorp.io/pro)

<a href="./doc/images/easyadmin-screenshot-index-light.webp" target="_blank">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="./doc/images/easyadmin-screenshot-index-dark.webp">
        <source media="(prefers-color-scheme: light)" srcset="./doc/images/easyadmin-screenshot-index-light.webp">
        <img src="./doc/images/easyadmin-screenshot-index-light.webp" alt="A list of plants in an EasyAdmin backend, with a main menu, search and filters">
    </picture>
</a>

## Quick Start

In a Symfony application with Doctrine entities:

```bash
composer require easycorp/easyadmin-bundle
php bin/console make:admin:dashboard
php bin/console make:admin:crud
```

Open `/admin` to see your dashboard. If you created the CRUD controller of a `Product` entity, it's at `/admin/product`.

## Ready for AI Coding Agents

EasyAdmin includes an [agent skill](https://symfony.com/bundles/EasyAdminBundle/current/ai-coding-agents.html) that teaches your coding agent to build backends with the version you have installed:

```bash
php bin/console easyadmin:ai:install
```

It works with Claude Code, Codex, Cursor, GitHub Copilot, Gemini CLI, Junie, Windsurf and other agents. It gives them:

- **The real API**: a reference generated from the source code and checked by our test suite
- **Recipes**: CRUD controllers, custom and batch actions, permissions, uploads, form layouts, functional tests
- **Solutions**: fixes for common error messages, and what to use in EasyAdmin 5 instead of EasyAdmin 4 code

Then ask for what you need:

> Create the admin for products and categories. Editors can create and edit products, but only admins can delete them.

Upgrades work the same way. [UPGRADE-AI.md](UPGRADE-AI.md) has a prompt for each version that needs changes in your code:

> Upgrade EasyAdmin to the latest version and follow `vendor/easycorp/easyadmin-bundle/UPGRADE-AI.md`.

Run `php bin/console easyadmin:ai:update` after each upgrade to refresh the skill, or [let Composer do it](https://symfony.com/bundles/EasyAdminBundle/current/ai-coding-agents.html#keeping-the-skill-up-to-date).
The skill is plain text that you commit to your repository. No network access, no telemetry.

## Everything Is PHP

This class gives you a product list with search, sorting and filters, and the forms to create and edit products:

```php
class ProductCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name');
        yield AssociationField::new('category');
        yield MoneyField::new('price')->setCurrency('EUR');
        yield BooleanField::new('isFeatured');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('category')->add('price');
    }
}
```

## Features

- **[Fields and forms](https://symfony.com/bundles/EasyAdminBundle/current/fields.html)**: 30+ field types (associations, file uploads, money, rich text, code...) in tabs, columns and fieldsets
- **[Actions](https://symfony.com/bundles/EasyAdminBundle/current/actions.html)**: your own buttons and batch operations
- **[Security](https://symfony.com/bundles/EasyAdminBundle/current/security.html)**: permissions per menu item, action, field and entity, using Symfony roles and voters
- **[Design](https://symfony.com/bundles/EasyAdminBundle/current/design.html)**: light and dark modes, custom colors and fonts, and Twig templates you can override
- **[Dashboards](https://symfony.com/bundles/EasyAdminBundle/current/dashboards.html)**: as many as you need, for example one for staff and another for customers
- **[Tests](https://symfony.com/bundles/EasyAdminBundle/current/tests.html)**: base classes and assertions to test your backend
- **Translations**: 39 locales, with support for right-to-left languages

## EasyAdmin Pro

A paid extension from the creator of EasyAdmin:

- **[Content Lock](https://symfony.com/bundles/EasyAdminBundle/current/content-lock.html)**: stop two people from overwriting each other's work
- **[Messenger Inspector](https://symfony.com/bundles/EasyAdminBundle/current/messenger-inspector.html)**: find failed background jobs, see what went wrong and retry them
- **[Markdown Editor](https://symfony.com/bundles/EasyAdminBundle/current/fields/MarkdownEditorField.html)**: write Markdown with a toolbar and live preview

EasyAdmin stays free and MIT-licensed. Pro helps fund its development.

**[See features and pricing →](https://easycorp.io/pro)**

## Versions

| Version | Symfony            | PHP  | Status               | Docs
| ------- | ------------------ | ---- | -------------------- | ----
| `5.x`   | 6.4, 7.x, 8.x      | 8.2+ | Maintained           | [5.x docs](https://symfony.com/bundles/EasyAdminBundle/5.x/index.html)
| `4.x`   | 5.4, 6.x, 7.x, 8.x | 8.1+ | No longer maintained | [4.x docs](https://symfony.com/bundles/EasyAdminBundle/4.x/index.html)

To move from 4.x to 5.x, read the [upgrade guide](UPGRADE.md).

## Contributing

Read the [contribution guidelines](.github/CONTRIBUTING.md), which also explain how to run EasyAdmin locally.
AI agents must follow [AGENTS.md](AGENTS.md).

EasyAdmin is created by [Javier Eguiluz](https://github.com/javiereguiluz) and [its contributors](https://github.com/EasyCorp/EasyAdminBundle/graphs/contributors), and released under the [MIT License](LICENSE.md).

Thanks to the companies that support EasyAdmin:

- **JetBrains** provides [PhpStorm](https://www.jetbrains.com/phpstorm/) through their Open Source License Program
- **Anthropic** provides Claude through [Claude for Open Source](https://claude.com/contact-sales/claude-for-oss) and looks for security vulnerabilities in EasyAdmin with [OSS Scanner](https://github.com/anthropics/oss-scanner)
