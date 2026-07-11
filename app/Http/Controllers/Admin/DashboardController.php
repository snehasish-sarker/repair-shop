<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResponseService;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(): Response
    {
        return $this->responseService->render(
            'Admin/Dashboard',
        );
    }
}