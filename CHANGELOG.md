# Changelog

Breaking and notable changes per release, following [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). While the version is `0.x`, a minor release may break.

## [Unreleased]

## [0.2.0]

- Raised the `studeo/content` dependency floor to `^0.2` (supporting `MediaRequirementsData` and per-preset upload requirements in `studeo/content` `0.2`).

## [0.1.0]

First release: headless, presentation-agnostic CMS consumer package under `Studeo\Cms\` built on `studeo/content` and `studeo/seo`. Provides hierarchical `CmsPage` with normalized paths, sibling ordering, and scheduled publication; shared `CmsFragment`; safe `CmsRedirect` with automatic slug-change `301` redirects; opt-out bounded `CmsMenu` and `CmsMenuItem` navigation; optional `cms.structure.frozen` lock; `CmsSeoService` fail-closed `WebPage` and `BreadcrumbList` JSON-LD; opt-in HTTP JSON API (`Cms::ignoreRoutes()`); opt-in `TimelineBlockDefinition` content widget; `php artisan cms:install`; `InputData` and `OutputData` DTOs; post-commit domain events; and dual PostgreSQL and MySQL support.
