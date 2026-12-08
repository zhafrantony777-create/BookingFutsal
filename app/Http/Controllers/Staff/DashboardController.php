<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\StaffDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StaffDashboardService $dashboardService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user && $user->isStaff(), 403);

        $roleLabel = $user->isAdmin() ? 'Admin' : 'Kasir';
        $dashboardData = $this->dashboardService->getDashboardData();

        return view('staff.dashboard', [
            'user' => $user,
            'roleLabel' => $roleLabel,
            'hasStaffBookingDetailRoute' => Route::has('staff.bookings.show'),
            ...$dashboardData,
        ]);
    }
}
