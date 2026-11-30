<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;
class DashboardController extends Controller {
    public function index(Request $request): View {
        $stats = [
            'orders'=>DB::table('orders')->count(),
            'hubs'=>DB::table('hubs')->count(),
            'brands'=>DB::table('brands')->count(),
            'deliveries'=>DB::table('deliveries')->count(),
        ];
        $availablePanels = auth()->user()->role === 'admin'
            ? ['orders', 'hubs', 'kitchen', 'deliveries', 'reports']
            : ['reports'];
        $activePanel = in_array($request->query('panel'), $availablePanels, true)
            ? $request->query('panel')
            : (auth()->user()->role === 'manager' ? 'reports' : '');

        return view('dashboard', compact('stats', 'activePanel'));
    }
}
