<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $service
    ) {}

    // UC16
    public function summary(ReportFilterRequest $request)
    {
        return response()->json(
            $this->service->getSummary($request->validated())
        );
    }
}
