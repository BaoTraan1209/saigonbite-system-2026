<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hub;
use App\Models\User;
use Illuminate\Http\Request;

class KitchenStaffController extends Controller
{
    public function index()
    {
        return response()->json([
            'hubs' => Hub::query()->orderBy('name')->get(['id', 'name', 'status']),
            'staff' => User::query()
                ->with('hub:id,name')
                ->where('role', 'kitchen')
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'email', 'hub_id']),
        ]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'kitchen', 404);

        $data = $request->validate([
            'hub_id' => ['required', 'integer', 'exists:hubs,id'],
        ]);

        $user->update(['hub_id' => (int) $data['hub_id']]);

        return response()->json($user->fresh()->load('hub:id,name'));
    }
}
