<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hub;
use App\Services\HubService;
use App\Http\Requests\ManagementRequest;

class HubController extends Controller
{
    public function __construct(
        private HubService $service
    ) {}

    //UC13
    //Danh sách Hub
    public function index()
    {
        return response()->json(
            $this->service->getAll()
        );
    }

    //Xem chi tiết Hub
    public function show(Hub $hub)
    {
        return response()->json(
            $this->service->getDetail($hub)
        );
    }

    //Tạo Hub mới
    public function store(ManagementRequest $request)
    {
        return response()->json(
            $this->service->create(
                $request->validated()
            ),
            201
        );
    }

    //Cập nhật Hub và công suất
    public function update(
        ManagementRequest $request,
        Hub $hub
    ) {
        return response()->json(
            $this->service->update(
                $hub,
                $request->validated()
            )
        );
    }

    public function changeStatus(
        ManagementRequest $request,
        Hub $hub
    ) {
        return response()->json(
            $this->service->changeStatus(
                $hub,
                $request->validated()['status']
            )
        );
    }
}