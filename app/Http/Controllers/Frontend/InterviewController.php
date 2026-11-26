<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class InterviewController extends Controller
{
    public function index(): View
    {
        return view('interviews.index', [
            'pageTitle' => 'Interviews',
        ]);
    }

    public function create(): View
    {
        return view('interviews.schedule', [
            'pageTitle' => 'Schedule Interview',
        ]);
    }

    public function show(string $id): View
    {
        return view('interviews.show', [
            'pageTitle' => 'Interview Details',
            'interviewId' => $id,
        ]);
    }
}
