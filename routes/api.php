<?php

declare(strict_types=1);

use Illuminate\Routing\Router;
use Studeo\Cms\Http\CmsRoutes;

CmsRoutes::register(app(Router::class));
