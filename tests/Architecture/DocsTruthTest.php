<?php

declare(strict_types=1);

use Studeo\Cms\Enums\CmsAbility;
use Studeo\Cms\Support\FrontendCatalogue;
use Studeo\Cms\Support\Tables;
use Studeo\Cms\Tests\Support\DocsInspector;
use Studeo\Cms\Tests\Support\PackageInspector;

it('keeps generated README, SPEC, and API regions and publish tags accurate', function (): void {
    $root = DocsInspector::packageRoot();

    foreach (['README.md', 'API.md'] as $document) {
        $markdown = (string) file_get_contents("{$root}/{$document}");
        $lines = DocsInspector::extractContentsRegion($document);
        $anchors = DocsInspector::headingAnchors($markdown);

        expect($lines)->not->toBeEmpty();

        foreach ($lines as $line) {
            expect(preg_match('/^\s*- \[[^\]]+\]\(#([a-z0-9-]+)\)$/', $line, $match))->toBe(1)
                ->and($anchors)->toContain($match[1] ?? '');
        }
    }

    expect(DocsInspector::parseTableRegion('SPEC.md', 'config-keys'))
        ->toBe([['Config Key', 'Type', 'Default'], ...DocsInspector::configFacts()]);

    $readme = (string) file_get_contents("{$root}/README.md");
    $api = (string) file_get_contents("{$root}/API.md");

    foreach (DocsInspector::registeredPublishTags() as $tag) {
        expect($readme)->toContain($tag)
            ->and($api)->toContain($tag);
    }
});

it('documents all public models, tables, abilities, contracts, queries, actions, DTOs, rules, events, exceptions, and install command in API.md', function (): void {
    $root = DocsInspector::packageRoot();
    $api = (string) file_get_contents("{$root}/API.md");
    $readme = (string) file_get_contents("{$root}/README.md");
    $spec = (string) file_get_contents("{$root}/SPEC.md");

    foreach (Tables::KEYS as $tableKey) {
        expect($api)->toContain('cms_'.$tableKey);
    }

    $expectedAbilities = array_map(static fn (CmsAbility $ability): string => $ability->value, CmsAbility::cases());
    foreach ($expectedAbilities as $abilityValue) {
        expect($api)->toContain($abilityValue);
    }

    preg_match_all('/`cms\.[a-z_]+\.[a-z_]+`/', $api, $abilityMatches);
    $documentedAbilities = array_values(array_unique(array_map(
        static fn (string $token): string => trim($token, '`'),
        $abilityMatches[0],
    )));
    expect(array_diff($documentedAbilities, $expectedAbilities))->toBe([]);

    $directories = ['Models', 'Contracts', 'Enums', 'Queries', 'Actions', 'Rules', 'Exceptions', 'Events', 'Data'];
    foreach ($directories as $directory) {
        foreach (DocsInspector::classesOf($directory) as $fqcn) {
            $shortName = substr($fqcn, (int) strrpos($fqcn, '\\') + 1);
            expect($api)->toContain($shortName);
        }
    }

    foreach (['Cms', 'CmsServiceProvider', 'InstallCmsCommand', 'CmsContentBridge', 'CmsSeoService', 'TimelineBlockDefinition'] as $namedClass) {
        expect($api)->toContain($namedClass);
    }

    foreach (['README.md', 'DESIGN.md', 'SPEC.md', 'API.md'] as $document) {
        $markdown = (string) file_get_contents("{$root}/{$document}");
        preg_match_all('/`(Studeo\\\\Cms\\\\(?:[A-Z][A-Za-z0-9_]*\\\\)*[A-Z][A-Za-z0-9_]*)`/', $markdown, $classMatches);

        foreach (array_unique($classMatches[1]) as $fqcn) {
            $exists = class_exists($fqcn) || interface_exists($fqcn) || enum_exists($fqcn);
            expect($exists)->toBeTrue("Document {$document} references non-existent type {$fqcn}");
        }
    }

    foreach ((new FrontendCatalogue)->all() as $frontend) {
        expect($readme)->toContain($frontend->key)->toContain($frontend->package)->toContain($frontend->installCommand)
            ->and($spec)->toContain($frontend->key)
            ->and($api)->toContain($frontend->key)->toContain($frontend->package)->toContain($frontend->installCommand);
    }
});

it('maintains valid relative markdown links and zero private-path leaks in public documentation', function (): void {
    $root = PackageInspector::packageRoot();
    $documents = ['README.md', 'DESIGN.md', 'SPEC.md', 'API.md', 'CHANGELOG.md', 'CONTRIBUTING.md', 'SECURITY.md'];
    $forbidden = ['.ai/', 'dev/agent', 'dev/scratch', 'dev/reviewer', 'AGENTS.md', 'CLAUDE.md', 'CODEX.md', '/Users/', 'C:\\Users\\', '<!-- TODO(docs):'];

    foreach ($documents as $document) {
        $content = (string) file_get_contents("{$root}/{$document}");

        foreach ($forbidden as $pattern) {
            expect($content)->not->toContain($pattern);
        }

        $stripped = DocsInspector::stripGeneratedRegions($content);
        preg_match_all('/\[[^\]]+\]\(([^)#\s]+\.md)(?:#[^)\s]+)?\)/', $stripped, $linkMatches);

        foreach ($linkMatches[1] as $relativeTarget) {
            if (str_contains($relativeTarget, '://')) {
                continue;
            }

            expect(is_file("{$root}/{$relativeTarget}"))->toBeTrue("Broken relative link {$relativeTarget} in {$document}");
        }
    }
});
