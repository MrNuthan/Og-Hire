<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(): View
    {
        return view('audit.index', [
            'pageTitle' => 'Audit Log',
        ]);
    }
}
