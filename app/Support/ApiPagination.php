<?php

namespace App\Support;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

final class ApiPagination
{
    public static function format(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        string $dataKey
    ): array {
        if (! is_subclass_of($resourceClass, JsonResource::class)) {
            throw new InvalidArgumentException('The resource class must extend JsonResource.');
        }

        return [
            $dataKey => $resourceClass::collection($paginator->getCollection()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }
}
