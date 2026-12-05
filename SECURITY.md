# Security

Please report suspected vulnerabilities privately to the package maintainer. Do not disclose credentials, private user data, or an exploitable proof of concept in a public issue.

`studeo/cms` does not authenticate users or select an authorization guard. Consuming applications must authenticate callers and provide authorization and access-policy decisions through the documented contracts.

## Trust boundaries and authorization

- **Fail-closed host contracts**: Authorization enters explicitly through `CmsAuthorizer`, defaulting to `DenyAllCmsAuthorizer`, while page visibility defaults fail closed for `Restricted` pages via `DefaultCmsAccessEvaluator` and actor resolution delegates to `CmsActorResolver` without importing host user models.
- **No global morph-map mutation**: `CmsContentBridge` attaches to `studeo/content` using explicit configured morph aliases and scalar IDs without calling `Relation::enforceMorphMap()`.

## Input validation, URI safety, and privacy

- **Safe redirect and path validation**: `Support\SafeUrls` and `Support\Paths` reject unsafe URI schemes, protocol-relative targets, directory traversal segments, and self-targeting redirects.
- **SEO privacy enforcement**: Unpublished, expired, or non-public pages fail closed through `studeo/seo`'s `SeoPrivacyGuard` to force `noindex, nofollow` and omit JSON-LD payloads.
