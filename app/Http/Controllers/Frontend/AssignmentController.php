<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function index(): View
    {
        return view('assignments.index', [
            'pageTitle' => 'Candidate Assignment',
        ]);
    }
}
