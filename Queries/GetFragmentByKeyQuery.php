<?php

declare(strict_types=1);

namespace Studeo\Cms\Queries;

use Studeo\Cms\Data\CmsFragmentData;
use Studeo\Cms\Data\ResolvedFragmentData;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Services\CmsContentBridge;

final class GetFragmentByKeyQuery
{
    public function __construct(
        private readonly CmsContentBridge $contentBridge,
    ) {}

    public function __invoke(string $key, bool $onlyEnabled = true): ?ResolvedFragmentData
    {
        $query = CmsFragment::query()->where('key', strtolower(trim($key)));

        if ($onlyEnabled) {
            $query->enabled();
        }

        $fragment = $query->first();

        if ($fragment === null) {
            return null;
        }

        return new ResolvedFragmentData(
            fragment: CmsFragmentData::fromModel($fragment),
            document: $this->contentBridge->publishedFragmentView($fragment),
        );
    }
}
