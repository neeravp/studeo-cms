<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Support\OutputData;

final readonly class SitemapEntryData extends OutputData
{
    public function __construct(
        public string $path,
        public string $url,
        public ?string $lastModified,
    ) {}
}
