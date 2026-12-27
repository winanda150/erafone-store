<?php

namespace App\Http\Controllers;

use App\Services\ErafoneRepository;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function index(): View
    {
        $metrics = $this->repository->buildDashboardData();

        return view('dashboard.index', $metrics);
    }
}
