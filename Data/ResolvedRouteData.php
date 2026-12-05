<?php

declare(strict_types=1);

namespace Studeo\Cms\Data;

use Studeo\Cms\Enums\RouteResolutionStatus;
use Studeo\Cms\Support\OutputData;
use Studeo\Content\DocumentView;

final readonly class ResolvedRouteData extends OutputData
{
    public function __construct(
        public RouteResolutionStatus $status,
        public ?CmsPageData $page = null,
        public ?DocumentView $document = null,
        public ?CmsRedirectData $redirect = null,
        public ?string $unauthorizedRedirect = null,
    ) {}
}
