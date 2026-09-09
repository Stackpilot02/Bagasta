<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return view('portal.dashboard', [
            'title' => 'Dashboard',
            'user' => $user,
            'now' => now()->timezone('Asia/Jakarta'),
        ]);
    }
}
