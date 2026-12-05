# API

Supported public surface for `studeo/cms`.

## Table of Contents

<!-- generated:contents -->
- [Namespace](#namespace)
- [Models](#models)
- [Tables](#tables)
- [Enums](#enums)
- [Contracts and extension points](#contracts-and-extension-points)
- [Queries and Actions](#queries-and-actions)
- [Services and Widgets](#services-and-widgets)
- [Opt-in HTTP JSON API](#opt-in-http-json-api)
- [Data transfer objects, rules, events, and exceptions](#data-transfer-objects-rules-events-and-exceptions)
- [Installation and companion packages](#installation-and-companion-packages)
<!-- /generated:contents -->

## Namespace

The package namespace is `Studeo\Cms\` rooted at the package directory, bootstrapped by `Studeo\Cms\CmsServiceProvider` and `Studeo\Cms\Cms` (`Cms::isStructureFrozen()`, `Cms::areMenusEnabled()`, `Cms::ignoreRoutes()`, `Cms::routesAreIgnored()`, `Cms::shouldRegisterRoutes()`, `Cms::flushState()`).

## Models

- `CmsPage` — hierarchical page record (`parent`, `children`, `scopeLive`, `isLiveAt`).
- `CmsFragment` — keyed reusable editorial fragment (`scopeEnabled`).
- `CmsRedirect` — URL redirect rule (`scopeActive`).
- `CmsMenu` — keyed bounded navigation menu container (`items`, `scopeEnabled`).
- `CmsMenuItem` — ordered menu link item targeting either a `CmsPage` or safe URL (`menu`, `parent`, `children`, `page`).
- `TimelineBlock` — typed block payload header for the `'timeline'` widget (`rows`).
- `TimelineRow` — ordered bar row within a `TimelineBlock` (`timelineBlock`).

## Tables

```text
cms_pages
cms_fragments
cms_redirects
cms_menus
cms_menu_items
cms_timeline_blocks
cms_timeline_rows
```

Table prefix and per-table overrides resolve through `Support\Tables`.

## Enums

- `Studeo\Cms\Enums\CmsPageStatus` (`draft`, `published`, `archived`)
- `Studeo\Cms\Enums\CmsVisibility` (`public`, `authenticated`, `restricted`)
- `Studeo\Cms\Enums\MenuTarget` (`_self`, `_blank`)
- `Studeo\Cms\Enums\TimelineEmphasis` (`normal`, `critical`)
- `Studeo\Cms\Enums\RouteResolutionStatus` (`page`, `redirect`, `unauthorized`, `not_found`)
- `Studeo\Cms\Enums\CmsAbility` (`cms.page.view`, `cms.page.create`, `cms.page.update`, `cms.page.publish`, `cms.page.delete`, `cms.fragment.view`, `cms.fragment.create`, `cms.fragment.update`, `cms.fragment.delete`, `cms.redirect.view`, `cms.redirect.manage`, `cms.menu.view`, `cms.menu.create`, `cms.menu.update`, `cms.menu.delete`)

## Contracts and extension points

- `CmsAuthorizer` and `CmsAuthorizationContext` — explicit authorization gate for CMS mutations and admin queries (defaults to `DenyAllCmsAuthorizer`).
- `CmsActorResolver` — resolves authenticated scalar actor identifiers (defaults to `DefaultCmsActorResolver`).
- `CmsAccessEvaluator` — evaluates public vs authenticated/restricted page visibility (defaults to `DefaultCmsAccessEvaluator`).

## Queries and Actions

- **Queries (`Studeo\Cms\Queries\`):** `ResolvePublicRouteQuery`, `GetPageByIdQuery`, `GetPageByPathQuery`, `ListPagesQuery`, `GetFragmentByKeyQuery`, `ListFragmentsQuery`, `ListRedirectsQuery`, `ListSitemapPagesQuery`, `ListMenusQuery`, `GetMenuByIdQuery`, `GetMenuByKeyQuery`.
- **Actions (`Studeo\Cms\Actions\`):** `CreatePageAction`, `UpdatePageAction`, `ReorderPagesAction`, `PublishPageAction`, `UnpublishPageAction`, `DeletePageAction`, `CreateFragmentAction`, `UpdateFragmentAction`, `DeleteFragmentAction`, `CreateRedirectAction`, `UpdateRedirectAction`, `DeleteRedirectAction`, `CreateMenuAction`, `UpdateMenuAction`, `DeleteMenuAction`, `CreateMenuItemAction`, `UpdateMenuItemAction`, `ReorderMenuItemsAction`, `DeleteMenuItemAction`.

## Services and Widgets

- `CmsContentBridge` — attaches, syncs blueprints on, reads `DocumentView`s from, and cleans up `studeo/content` documents for `CmsPage` and `CmsFragment`.
- `CmsSeoService` — generates privacy-guarded `SeoMetaData`, canonical URLs, and serialized `WebPage` / `BreadcrumbList` JSON-LD via `studeo/seo`.
- `TimelineBlockDefinition` — `Studeo\Content\Contracts\BlockTypeDefinition` implementation for `'timeline'` Gantt/schedule widgets.
- Supporting services: `CmsAuthorizationService`, `CmsValidationService`, `DefaultCmsAccessEvaluator`, `PagePathResolver`, `PageOrderingService`, `RedirectSyncService`, `StructureFreezeGuard`, `MenuValidationService`, `MenuGuardService`, `MenuHierarchyInspector`, `MenuOrderingService`, `MenuTreeResolver`.

## Opt-in HTTP JSON API

Mounted only when configuration `routes.enabled` is `true` and `Cms::ignoreRoutes()` has not been called (`Http\CmsRoutes`, `Http\CmsActorContext`, `Http\CmsExceptionResponder`, `Http\CmsResourceLocator`):

- **Middleware:** `HandleCmsExceptions`, `ResolveCmsActor`, `RequireCmsActor`, `RequireMenusEnabled`.
- **Public endpoints (`GET`):** `{prefix}/resolve`, `{prefix}/sitemap`, `{prefix}/fragments/{key}`, `{prefix}/menus/{key}`.
- **Protected endpoints (under `RequireCmsActor`):** `GET|POST {prefix}/pages`, `PUT {prefix}/pages/order`, `GET|PATCH|DELETE {prefix}/pages/{page}`, `POST {prefix}/pages/{page}/publish`, `POST {prefix}/pages/{page}/unpublish`, `GET|POST {prefix}/fragments`, `PATCH|DELETE {prefix}/fragments/{fragment}`, `GET|POST {prefix}/redirects`, `PATCH|DELETE {prefix}/redirects/{redirect}`, `GET|POST {prefix}/menus`, `GET|PATCH|DELETE {prefix}/menus/{menu}`, `POST {prefix}/menus/{menu}/items`, `PUT {prefix}/menus/{menu}/items/order`, `PATCH|DELETE {prefix}/menu-items/{item}`.

## Data transfer objects, rules, events, and exceptions

- **Inputs (`InputData`):** `CreatePageInput`, `UpdatePageInput`, `ReorderPagesInput`, `CreateFragmentInput`, `UpdateFragmentInput`, `CreateRedirectInput`, `UpdateRedirectInput`, `CreateMenuInput`, `UpdateMenuInput`, `CreateMenuItemInput`, `UpdateMenuItemInput`, `ReorderMenuItemsInput`.
- **Outputs (`OutputData`):** `CmsPageData`, `CmsFragmentData`, `CmsRedirectData`, `CmsMenuData`, `CmsMenuItemData`, `ResolvedMenuData`, `ResolvedMenuItemData`, `ResolvedRouteData`, `ResolvedFragmentData`, `SitemapEntryData`, `TimelineBlockData`, `TimelineRowData`.
- **Rules (`Studeo\Cms\Rules\`):** `CmsPathRule`, `CmsSlugRule`, `CmsKeyRule`, `SafeRedirectTargetRule`.
- **Post-commit Events (`Studeo\Cms\Events\`):** `PageCreated`, `PageUpdated`, `PagesReordered`, `PagePublished`, `PageUnpublished`, `PageDeleted`, `FragmentCreated`, `FragmentUpdated`, `FragmentDeleted`, `RedirectCreated`, `RedirectUpdated`, `RedirectDeleted`, `MenuCreated`, `MenuUpdated`, `MenuDeleted`, `MenuItemCreated`, `MenuItemUpdated`, `MenuItemsReordered`, `MenuItemDeleted`.
- **Exceptions (`Studeo\Cms\Exceptions\`):** `CmsException` (abstract), `CmsAuthorizationException`, `CmsNotFoundException`, `DuplicatePathException`, `DuplicateKeyException`, `InvalidHierarchyException`, `InvalidMenuException`, `InvalidRedirectException`, `StructureFrozenException`.
- **Support (`Studeo\Cms\Support\`):** `InputData`, `OutputData`, `PublicAction`, `Tables`, `Paths`, `SafeUrls`, `DtoValues`, `DenyAllCmsAuthorizer`, `Frontend`, `FrontendCatalogue`, `InstalledPackages`.

## Installation and companion packages

- Console command `cms:install` (`Studeo\Cms\Console\InstallCmsCommand`) with `--frontend=` (`livewire`, `inertia`, `none`) and `--force`.
- Publish tags: `cms-config` (`config/cms.php`) and `cms-migrations` (`database/migrations`).
- Companion frontends: `livewire` -> `studeo/cms-livewire` (`cms-livewire:install`); `inertia` -> `studeo/cms-inertia-vue` (`cms-inertia-vue:install`).
