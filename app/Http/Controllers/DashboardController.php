<?php

namespace App\Http\Controllers;

use App\Actions\Task\GetTodaysTasks;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, GetTodaysTasks $getTodaysTasks): View
    {
        $tasks = $getTodaysTasks->execute($request->user());

        return view('dashboard', compact('tasks'));
    }
}
