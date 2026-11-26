<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ShellController extends Controller
{
    public function index(): View
    {
        return view('foundation.index', [
            'pageTitle' => 'OG Hire — Foundation',
        ]);
    }

    public function modulePlaceholder(string $title, string $phase, string $capability = ''): View
    {
        return view('foundation.module-placeholder', [
            'pageTitle' => $title,
            'moduleTitle' => $title,
            'targetPhase' => $phase,
            'requiredCapability' => $capability,
        ]);
    }
}
