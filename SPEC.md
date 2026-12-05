# Specification

Observable behavior of `studeo/cms`. Conceptual public names are listed in [API.md](API.md).

## Pages and hierarchy

`CmsPage` models addressable website pages with optional parent-child nesting (`parent_id`), `slug`, unique normalized `path`, `is_home` flag, `template`, `blueprint_key`, `status` (`draft`, `published`, `archived`), `visibility` (`public`, `authenticated`, `restricted`), `access_policy_key`, `unauthorized_redirect`, `position`, `is_in_sitemap`, `published_at`, `unpublished_at`, and SEO overrides.

- At most one home page (`is_home = true`) may exist, with normalized `path = ''` and `parent_id = null`.
- Assigning a `parent_id` that creates a hierarchy cycle or points to a missing parent throws `InvalidHierarchyException` or `CmsNotFoundException`.
- Updating a page's `slug`, `parent_id`, or `is_home` atomically recalculates its `path` and recursively updates descendant page paths.
- Deleting a page that still has child pages is rejected with `InvalidHierarchyException`. Deleting a leaf page cleans up attached `studeo/content` documents via `CmsContentBridge` and compacts remaining sibling positions.
- Creating a page without an explicit `position` appends it to the end of its sibling group under the target `parent_id`, and reparenting without an explicit `position` appends to the new sibling group while compacting the previous parent's siblings.
- `ReorderPagesAction` atomically rewrites contiguous zero-based `position` values for an exact sibling set under a parent, returning `false` cleanly on no-ops without dispatching `PagesReordered` and rejecting missing, duplicate, or cross-parent page IDs with `InvalidHierarchyException`.
- A page is live only when `status === CmsPageStatus::Published`, `published_at` is null or in the past/present, and `unpublished_at` is null or strictly in the future.

## Structure freeze

When `cms.structure.frozen` is `true` (`Cms::isStructureFrozen()`), `StructureFreezeGuard` enforces a package-level structural lock after RBAC authorization:

- `CreatePageAction`, `DeletePageAction`, `CreateFragmentAction`, `DeleteFragmentAction`, `CreateMenuAction`, and `DeleteMenuAction` throw `StructureFrozenException`.
- `UpdatePageAction` throws `StructureFrozenException` if `slug`, `parent_id`, `is_home`, `template`, or `blueprint_key` changes from its persisted value, while permitting updates to `title`, `subtitle`, `status`, `visibility`, publication window fields, `is_in_sitemap`, and SEO/OG overrides.
- `UpdateFragmentAction` throws `StructureFrozenException` if `key` or `blueprint_key` changes from its persisted value, while permitting updates to `name`, `description`, and `is_enabled`.
- `UpdateMenuAction` throws `StructureFrozenException` if `key`, `max_root_items`, or `max_depth` changes from its persisted value, while permitting updates to `name`, `description`, and `is_enabled`.
- `ReorderPagesAction`, `PublishPageAction`, `UnpublishPageAction`, menu item Actions (`CreateMenuItemAction`, `UpdateMenuItemAction`, `ReorderMenuItemsAction`, `DeleteMenuItemAction` within existing container bounds), and redirect Actions (`CreateRedirectAction`, `UpdateRedirectAction`, `DeleteRedirectAction`) continue to operate normally.

## Fragments

`CmsFragment` represents keyed reusable editorial regions (`key`, `name`, `description`, `blueprint_key`, `is_enabled`) backed by `studeo/content` documents via `Cms::fragmentMorphAlias()`.

- Keys are unique lowercase ASCII identifiers validated by `CmsKeyRule`.
- `GetFragmentByKeyQuery` excludes disabled fragments by default (`$onlyEnabled = true`) and resolves the published `DocumentView` when present.

## Navigation menus (opt-out)

When `cms.menus.enabled` is `true` (`Cms::areMenusEnabled()`):

- `CmsMenu` declares a unique `key` (`CmsKeyRule`), `name`, `description`, optional `max_root_items`, `max_depth`, and `is_enabled`.
- `CmsMenuItem` entries belong to a menu (`menu_id`), optionally nest under a same-menu parent (`parent_id`), carry contiguous sibling `position` values, target either a `CmsPage` (`page_id`) or a safe URL (`url`, validated via `SafeUrls`)—never both and never neither—and specify `MenuTarget` (`_self` or `_blank`), optional `icon`, and `is_visible`.
- Placement and container bound updates enforce root-slot caps (`max_root_items`), nesting caps (`parentDepth + 1 + subtreeHeight <= max_depth`), cycle prevention, and same-menu parent scoping via `InvalidMenuException`.
- `GetMenuByKeyQuery` resolves visible items recursively, translates `page_id` references dynamically to live page paths (and `'/'` for home), and omits unpublished, expired, orphaned, or visitor-unauthorized items and their subtrees via `CmsAccessEvaluator`.
- When `cms.menus.enabled` is `false`, `GetMenuByKeyQuery` and `GetMenuByIdQuery` return `null`, `ListMenusQuery` returns an empty list, menu write Actions fail closed after authorization checks with `InvalidMenuException`, and menu HTTP endpoints return not-found responses.

## Opt-in HTTP JSON routes

When `cms.routes.enabled` is `true` and `Cms::ignoreRoutes()` was not called before service provider boot, `CmsServiceProvider` mounts REST endpoints under `cms.routes.prefix` and `cms.routes.middleware`:

- Calling `Cms::ignoreRoutes()` after route registration has been evaluated throws `LogicException`.
- Public endpoints (`resolve`, `sitemap`, `fragments/{key}`, and `menus/{key}` when menus are enabled) pass any resolved actor ID without requiring login.
- Protected resource endpoints require a resolved actor via `RequireCmsActor` (`401` unauthenticated) and enforce `CmsAuthorizer` inside every Query and Action (`403` forbidden), mapping domain errors cleanly to JSON HTTP responses.

## Redirects and loop safety

`CmsRedirect` maps normalized `source_path` values to validated `target_url` values with HTTP status `301` or `302`, active toggle, and optional hit tracking (`hits`, `last_hit_at`).

- Self-redirects (relative paths resolving back to `source_path`) and unsafe targets are rejected via `InvalidRedirectException` and `SafeRedirectTargetRule`.
- When a published page's `path` changes (and `cms.redirects.auto_create_on_slug_change` is enabled), a `301` redirect is automatically recorded from the previous non-empty path to the new URI path.
- Whenever a page creates or moves onto a path, any conflicting redirect matching that new `source_path` is removed to prevent redirect loops.

## Public route resolution and access control

`ResolvePublicRouteQuery` normalizes incoming paths and resolves in order:

1. A live `CmsPage` matching the normalized path, evaluated through `CmsAccessEvaluator`:
   - `Public` pages are accessible to guests and actors (`RouteResolutionStatus::Page`).
   - `Authenticated` pages require a non-empty actor ID.
   - `Restricted` pages fail closed under `DefaultCmsAccessEvaluator` until a host evaluator grants access; unauthorized hits return `RouteResolutionStatus::Unauthorized` with any configured `unauthorized_redirect`.
2. An active `CmsRedirect` matching the normalized path (`RouteResolutionStatus::Redirect`), optionally incrementing hit counters.
3. Otherwise `RouteResolutionStatus::NotFound`.

## SEO metadata and sitemaps

- `CmsSeoService::forPage()` delegates to `studeo/seo` (`SeoMetadataBuilder`, `JsonLdBuilder`, `JsonLdSerializer`, `CanonicalUrlNormalizer`) to produce canonical URLs, Open Graph/Twitter metadata, `WebPage` JSON-LD, and ancestor `BreadcrumbList` JSON-LD.
- Unpublished, expired, or non-`Public` pages are treated as non-public (`isPublic = false`), causing `SeoPrivacyGuard` to force `noindex, nofollow` and strip JSON-LD/share payloads.
- `ListSitemapPagesQuery` returns only live, `Public`, `is_in_sitemap = true` pages.

## Timeline widget

When `cms.widgets.timeline.enabled` is `true`, `CmsServiceProvider` registers `TimelineBlockDefinition` (`type() === 'timeline'`) into `studeo/content`'s `BlockTypeRegistry`.

- Payloads store optional `title`, `subtitle`, `first_column_label`, ordered `columns`, and ordered `rows` (`label`, `start_pct`, `length_pct`, `emphasis`).
- Validation ensures `start_pct` is `0..100`, `length_pct > 0`, `start_pct + length_pct <= 100`, and `emphasis` is `normal` or `critical`.
- Cloning via `cloneToBlock()` deep-copies both `TimelineBlock` and `TimelineRow` rows so `studeo/content` draft/publish workflows preserve full schedule state.

## Configuration

<!-- generated:config-keys -->
| Config Key | Type | Default |
| --- | --- | --- |
| `table_prefix` | `string` | `'cms_'` |
| `tables.pages` | `string` | `'pages'` |
| `tables.fragments` | `string` | `'fragments'` |
| `tables.redirects` | `string` | `'redirects'` |
| `tables.menus` | `string` | `'menus'` |
| `tables.menu_items` | `string` | `'menu_items'` |
| `tables.timeline_blocks` | `string` | `'timeline_blocks'` |
| `tables.timeline_rows` | `string` | `'timeline_rows'` |
| `morph_aliases.page` | `string` | `'cms_page'` |
| `morph_aliases.fragment` | `string` | `'cms_fragment'` |
| `redirects.auto_create_on_slug_change` | `bool` | `true` |
| `structure.frozen` | `bool` | `false` |
| `menus.enabled` | `bool` | `true` |
| `widgets.timeline.enabled` | `bool` | `true` |
| `seo.site_name` | `null` | `null` |
| `seo.default_robots` | `string` | `'index, follow'` |
| `routes.enabled` | `bool` | `false` |
| `routes.prefix` | `string` | `'api/cms'` |
| `routes.middleware` | `array` | `['api']` |
<!-- /generated:config-keys -->

## Installation command

- `php artisan cms:install` publishes `config/cms.php` (`--force` to overwrite) and package migrations non-destructively while guiding frontend setup (`--frontend=livewire`, `inertia`, or `none`).
- Non-interactive invocations without `--frontend` fail cleanly without modifying files and print an example invocation.
