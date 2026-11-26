<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ResumeController extends Controller
{
    public function index(): View
    {
        return view('resumes.index', [
            'pageTitle' => 'Resume Management',
        ]);
    }
}
