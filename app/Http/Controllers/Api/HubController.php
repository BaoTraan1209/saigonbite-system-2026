<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hub;
use App\Services\HubService;
use App\Http\Requests\ManagementRequest;
use Illuminate\Http\Request;

class HubController extends Controller
{
    public function __construct(
        private HubService $service
    ) {}

    //UC13
    //Danh sách Hub
    public function index(Request $request)
    {
        return response()->json(
            $this->service->getAll($request->user()?->role === 'customer' || $request->boolean('available'))
        );
    }

    //Xem chi tiết Hub
    public function show(Request $request, Hub $hub)
    {
        $hub = $this->service->getDetail($hub);
        abort_if($request->user()?->role === 'customer' && ! $hub->accepting_orders, 404);

        return response()->json($hub);
    }

    //Tạo Hub mới
    public function store(ManagementRequest $request)
    {
        return response()->json(
            $this->service->create(
                $request->validated(),
                $request->user()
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
                $request->validated(),
                $request->user()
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
                $request->validated()['status'],
                $request->user()
            )
        );
    }

    public function syncBrands(ManagementRequest $request, Hub $hub)
    {
        return response()->json(
            $this->service->syncBrands($hub, $request->validated()['brand_ids'], $request->user())
        );
    }
}
