<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(): View
    {
        return view('offers.index', [
            'pageTitle' => 'Offers & Approvals',
        ]);
    }
}
