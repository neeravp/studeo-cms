# Studeo CMS

Headless, presentation-agnostic CMS consumer package for Laravel built on `studeo/content` and `studeo/seo`.

## Status

Published for the maintainer's own use and offered as-is under the MIT license. The version line is `0.x`: a minor release may break, so pin `^0.1`. Issues and pull requests may go unanswered; forks are welcome. Security reports go through the private reporting route in [SECURITY.md](SECURITY.md).

## Table of Contents

<!-- generated:contents -->
- [Status](#status)
- [Overview](#overview)
- [Installation](#installation)
- [Documentation](#documentation)
- [License](#license)
<!-- /generated:contents -->

## Overview

`studeo/cms` provides hierarchical pages (`CmsPage`), keyed shared fragments (`CmsFragment`), HTTP redirects (`CmsRedirect`), opt-out bounded navigation menus (`CmsMenu` and `CmsMenuItem`), privacy-guarded SEO metadata (`CmsSeoService`), opt-in HTTP JSON endpoints, and reusable editorial widgets (`TimelineBlockDefinition`) without shipping views, CSS, or authentication logic.

- **Structured content delegation**: Pages and fragments attach to `studeo/content` `Document`s via explicit configured morph aliases (`cms.morph_aliases.page`, `cms.morph_aliases.fragment`) and opaque scalar identifiers.
- **Public route resolution**: `ResolvePublicRouteQuery` resolves live pages by normalized path (evaluating scheduled publication windows and `CmsAccessEvaluator`), falls back to active redirects, and fails closed for restricted pages.
- **Bounded navigation menus**: When `cms.menus.enabled` is enabled, `CmsMenu` and `CmsMenuItem` model slot- and depth-capped header/footer menus that dynamically resolve live page URLs and hide unpublished or unauthorized links; sites with layout-owned navbars can opt out by setting `cms.menus.enabled` to `false`.
- **Opt-in HTTP JSON API**: Public read and actor-authenticated management JSON routes stay disabled by default (`cms.routes.enabled`) and can be suppressed programmatically via `Cms::ignoreRoutes()`.
- **Reusable widgets**: `TimelineBlockDefinition` registers an opt-in `'timeline'` block type in `studeo/content`'s `BlockTypeRegistry` for Gantt/schedule bars that participate in draft cloning, promotion, and blueprint synchronization.

## Installation

Install the package with Composer and run the installer command:

```bash
composer require studeo/cms:^0.1
php artisan cms:install --frontend=livewire
```

Supported `--frontend` values:

- `livewire` — configures integration with `studeo/cms-livewire` (`php artisan cms-livewire:install`).
- `inertia` — configures integration with `studeo/cms-inertia-vue` (`php artisan cms-inertia-vue:install`).
- `none` — configures headless core usage without a frontend companion package.

Pass `--force` to overwrite an existing `config/cms.php`. You may also publish assets selectively via `php artisan vendor:publish` using tags `cms-config` and `cms-migrations`.

## Documentation

- [DESIGN.md](DESIGN.md) — architectural principles, boundaries, and widget design.
- [SPEC.md](SPEC.md) — observable behavior for pages, fragments, redirects, SEO, widgets, and installation.
- [API.md](API.md) — models, enums, contracts, queries, actions, DTOs, rules, events, exceptions, and extension points.

## License

MIT. See [LICENSE](LICENSE).
