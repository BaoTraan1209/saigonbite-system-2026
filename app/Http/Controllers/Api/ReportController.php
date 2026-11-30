<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $service
    ) {}

    // UC16
    public function summary()
    {
        return response()->json(
            $this->service->getSummary()
        );
    }
}