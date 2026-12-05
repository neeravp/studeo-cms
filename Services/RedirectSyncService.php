<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Models\CmsPage;
use Studeo\Cms\Models\CmsRedirect;
use Studeo\Cms\Support\Paths;

final class RedirectSyncService
{
    public function removeConflictingRedirect(string $pagePath): void
    {
        CmsRedirect::query()
            ->where('source_path', $pagePath)
            ->delete();
    }

    public function recordSlugChangeRedirect(CmsPage $page, string $previousPath, string $newPath): void
    {
        if (! $this->shouldRecordRedirect($page, $previousPath, $newPath)) {
            return;
        }

        $targetUrl = Paths::toUriPath($newPath);
        $this->removeConflictingRedirect($newPath);

        CmsRedirect::query()->updateOrCreate(
            ['source_path' => $previousPath],
            [
                'target_url' => $targetUrl,
                'status_code' => 301,
                'is_active' => true,
            ],
        );
    }

    private function shouldRecordRedirect(CmsPage $page, string $previousPath, string $newPath): bool
    {
        return (bool) config('cms.redirects.auto_create_on_slug_change', true)
            && $previousPath !== $newPath
            && $previousPath !== ''
            && $page->isLiveAt();
    }
}
