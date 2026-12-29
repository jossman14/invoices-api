<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * Parameter paginasi. Badan respons tetap larik polos; metadata dikirim lewat header.
 */
class ListRequest extends ApiRequest
{
    private const DEFAULT_PER_PAGE = 50;

    private const MAX_PER_PAGE = 100;

    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1', 'max:1000000'],
            'per_page' => ['integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', self::DEFAULT_PER_PAGE);
    }

    public function respond(LengthAwarePaginator $page, mixed $body = null): JsonResponse
    {
        $page->appends($this->only('per_page'));

        $links = array_filter([
            'prev' => $page->previousPageUrl(),
            'next' => $page->nextPageUrl(),
        ]);

        return response()->json($body ?? $page->items(), 200, array_filter([
            'X-Total-Count' => (string) $page->total(),
            'X-Page' => (string) $page->currentPage(),
            'X-Per-Page' => (string) $page->perPage(),
            'Link' => implode(', ', array_map(fn ($rel, $url) => "<$url>; rel=\"$rel\"", array_keys($links), $links)),
        ], fn ($value) => $value !== ''));
    }
}
