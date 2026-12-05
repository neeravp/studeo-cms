<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\OutputData;
use Studeo\Content\DocumentView;

final readonly class ResolvedFragmentData extends OutputData
{
    public function __construct(
        public CmsFragmentData $fragment,
        public ?DocumentView $document = null,
    ) {}
}
