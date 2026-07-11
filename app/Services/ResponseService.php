<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ResponseService
{
    public function render(
        string $component,
        array $props = [],
    ): Response {
        return Inertia::render($component, $props);
    }

    public function success(
        string $message,
        ?string $routeName = null,
        array $routeParameters = [],
    ): RedirectResponse {
        return $this
            ->redirect($routeName, $routeParameters)
            ->with('success', $message);
    }

    public function fail(
        string $message,
        ?string $routeName = null,
        array $routeParameters = [],
    ): RedirectResponse {
        return $this
            ->redirect($routeName, $routeParameters)
            ->with('error', $message);
    }

    public function validationFail(
        array $errors,
        string $message = 'Please check the submitted information.',
    ): RedirectResponse {
        return back()
            ->withErrors($errors)
            ->withInput()
            ->with('error', $message);
    }

    public function jsonSuccess(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = 200,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    public function jsonFail(
        string $message = 'Request failed.',
        mixed $errors = null,
        int $statusCode = 400,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }

    public function pagination(
        LengthAwarePaginator $paginator,
        ?Closure $transform = null,
    ): array {
        $data = collect($paginator->items());

        if ($transform !== null) {
            $data = $data->map($transform);
        }

        return [
            'data' => $data->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'previous' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }

    private function redirect(
        ?string $routeName,
        array $routeParameters,
    ): RedirectResponse {
        if ($routeName !== null) {
            return redirect()->route(
                $routeName,
                $routeParameters,
            );
        }

        return back();
    }
}