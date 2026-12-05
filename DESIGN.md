# Design

Why `studeo/cms` is shaped as it is. Observable behavior is in [SPEC.md](SPEC.md) and the supported public surface is in [API.md](API.md).

## Purpose

`studeo/cms` sits between `studeo/content` (structured content trees) and host applications, providing hierarchical pages, shared fragments, URL redirects, SEO metadata orchestration, and reusable editorial widgets while remaining completely headless and theme-agnostic.

## Ecosystem boundaries

- **`studeo/content` (content engine):** Owns `Document -> Section -> Article -> Block`, typed core blocks, blueprints, and draft/published staging.
- **`studeo/cms` (domain consumer):** Owns `CmsPage` routing paths and schedules, `CmsFragment` shared regions, `CmsRedirect` rules, `CmsSeoService` (`studeo/seo`), explicit visibility and authorizer boundaries, and reusable domain widgets such as `TimelineBlockDefinition`.
- **Host applications and optional frontends (`studeo/cms-livewire`, `studeo/cms-inertia-vue`):** Own Blade/Vue layouts, Tailwind CSS design tokens, site blueprints, and admin screens.

## Morph aliases without global side effects

`CmsContentBridge` connects `CmsPage` and `CmsFragment` records to `studeo/content` using explicit configured morph aliases (`cms.morph_aliases.page` and `cms.morph_aliases.fragment`) and scalar string IDs. It never alters Laravel's global `Relation::enforceMorphMap()` configuration.

## Dual-database path uniqueness

Because database engines differ on how `NULL` values behave inside composite unique constraints such as `(parent_id, slug)`, `cms_pages` enforces uniqueness on the normalized non-null `path` column (empty string `''` for the home page and normalized slash-separated paths for all other pages), reinforced by row locking inside `PagePathResolver`.

## Navigation decoupled from CMS pages

Primary site navigation stays intentionally decoupled from `CmsPage` records. Generating header navigation automatically from CMS pages ties horizontal navbar capacity to content growth—adding a new page can overflow or break the header layout. Instead:

- Sites with layout-owned navbars can opt out completely by setting `cms.menus.enabled` to `false` (`Cms::areMenusEnabled()`), disabling menu queries, write actions, and menu routes cleanly.
- Sites with admin-editable navigation opt into bounded `CmsMenu` containers with explicit `max_root_items` (capping top-level slots independently of nested dropdown children) and `max_depth` limits, while `MenuTreeResolver` dynamically resolves live page targets and filters unauthorized items per visitor.

## Optional structure freeze

`cms.structure.frozen` (`Cms::isStructureFrozen()`) provides an optional package-level lock for fixed-scope or handed-over websites. While host RBAC restricts day-to-day editors from creating or deleting structural records, enabling the structure freeze blocks page/fragment creation, deletion, and structural metadata changes (`slug`, `parent_id`, `is_home`, `template`, `blueprint_key`, fragment `key`) as well as menu container creation, deletion, and bound changes (`key`, `max_root_items`, `max_depth`) inside `studeo/cms` Actions, while keeping copy, SEO/OG metadata, publishing, sibling page reordering (`ReorderPagesAction`), bounded menu item updates, redirects, and structured `studeo/content` drafts editable.

## Opt-in headless HTTP JSON API

HTTP JSON endpoints remain dormant by default (`cms.routes.enabled = false`) and expose `Cms::ignoreRoutes()` / `Cms::routesAreIgnored()` so host applications or standalone frontends can guarantee routes never register outside explicit opt-in. Companion frontend packages own their own admin screens and never suppress core API opt-in state unasked.

## Reusable widgets via BlockTypeDefinition

Editorial widgets whose data participates in draft preview, cloning, promotion, and blueprint synchronization implement `Studeo\Content\Contracts\BlockTypeDefinition` rather than inventing a parallel widget table hierarchy. `TimelineBlockDefinition` stores structured schedule columns and rows in dedicated `cms_timeline_*` tables without cross-package foreign keys to `content_blocks`.

## Package conventions

- Root namespace `Studeo\Cms\` with zero views, zero CSS/JS assets, and zero host `User` coupling.
- Single-responsibility invokable Actions (`Actions\`) inside native database transactions emitting `final readonly` scalar/enum `Events\` post-commit via `DB::afterCommit()`, paired with read-only Queries (`Queries\`).
- Fail-closed defaults (`DenyAllCmsAuthorizer`, `DefaultCmsAccessEvaluator`, `SafeUrls`) and explicit host contracts.
