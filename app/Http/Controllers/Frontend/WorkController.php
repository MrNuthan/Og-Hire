<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class WorkController extends Controller
{
    public function index(): View
    {
        return view('work.index', [
            'pageTitle' => 'Your Work',
        ]);
    }
}
