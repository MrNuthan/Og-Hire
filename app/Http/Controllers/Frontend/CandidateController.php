<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function index(): View
    {
        return view('candidates.index', [
            'pageTitle' => 'Candidates',
        ]);
    }

    public function create(): View
    {
        return view('candidates.form', [
            'pageTitle' => 'Add Candidate',
            'candidateId' => null,
        ]);
    }

    public function show(string $id): View
    {
        return view('candidates.show', [
            'pageTitle' => 'Candidate Details',
            'candidateId' => $id,
        ]);
    }

    public function edit(string $id): View
    {
        return view('candidates.form', [
            'pageTitle' => 'Edit Candidate',
            'candidateId' => $id,
        ]);
    }

    public function import(): View
    {
        return view('candidates.import', [
            'pageTitle' => 'Import & Export',
        ]);
    }
}
