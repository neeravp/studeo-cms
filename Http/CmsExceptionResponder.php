<?php

declare(strict_types=1);

namespace Studeo\Cms\Http;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Studeo\Cms\Exceptions\CmsAuthorizationException;
use Studeo\Cms\Exceptions\CmsException;
use Studeo\Cms\Exceptions\CmsNotFoundException;
use Studeo\Cms\Exceptions\DuplicateKeyException;
use Studeo\Cms\Exceptions\DuplicatePathException;
use Studeo\Cms\Exceptions\InvalidHierarchyException;
use Studeo\Cms\Exceptions\InvalidMenuException;
use Studeo\Cms\Exceptions\InvalidRedirectException;
use Studeo\Cms\Exceptions\StructureFrozenException;

final class CmsExceptionResponder
{
    public function fromCmsException(CmsException $exception): JsonResponse
    {
        [$status, $code] = $this->mapCmsException($exception);

        return $this->jsonError($status, $code, $exception->getMessage());
    }

    public function fromAuthorizationException(AuthorizationException $exception): JsonResponse
    {
        return $this->jsonError(403, 'forbidden', $exception->getMessage());
    }

    public function unauthenticated(): JsonResponse
    {
        return $this->jsonError(401, 'unauthenticated', 'Authentication is required to access this CMS resource.');
    }

    public function notFound(string $message): JsonResponse
    {
        return $this->jsonError(404, 'not_found', $message);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function mapCmsException(CmsException $exception): array
    {
        return match ($exception::class) {
            CmsNotFoundException::class => [404, 'not_found'],
            CmsAuthorizationException::class => [403, 'forbidden'],
            StructureFrozenException::class => [409, 'structure_frozen'],
            DuplicatePathException::class => [409, 'duplicate_path'],
            DuplicateKeyException::class => [409, 'duplicate_key'],
            InvalidHierarchyException::class => [422, 'invalid_hierarchy'],
            InvalidRedirectException::class => [422, 'invalid_redirect'],
            InvalidMenuException::class => [422, 'invalid_menu'],
            default => [422, 'cms_error'],
        };
    }

    private function jsonError(int $status, string $code, string $message): JsonResponse
    {
        return new JsonResponse([
            'error' => $code,
            'message' => $message,
        ], $status);
    }
}
