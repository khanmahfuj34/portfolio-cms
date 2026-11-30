<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService
    ) {}

    /**
     * Display the Super Admin Dashboard and Portfolios list.
     */
    public function index(Request $request): View
    {
        $data = $this->portfolioService->getListingData(
            search: (string) $request->query('search', ''),
            status: $request->query('status')
        );

        return view('admin.dashboard', $data);
    }
}
