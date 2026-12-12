<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'pending' => Brand::where('status', 'pending')->count(),
                'approved' => Brand::where('status', 'approved')->count(),
                'declined' => Brand::where('status', 'declined')->count(),
                'products' => Product::count(),
                'published' => Product::where('is_published', true)->count(),
                'orders' => Order::count(),
                'users' => User::where('is_admin', false)->count(),
                'categories' => Category::count(),
            ],
            'waiting' => Brand::with('user:id,name')
                ->where('status', 'pending')
                ->orderBy('id')
                ->limit(5)
                ->get(['id', 'user_id', 'name', 'district', 'created_at']),
        ]);
    }
}