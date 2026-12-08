<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use BJTheCod3r\Docket\Facades\Docket;
use BJTheCod3r\Docket\Models\Report;
use Illuminate\Support\Facades\Auth;
use App\Models\User; 

class ReportController extends Controller
{
    // 1. Function para makita ang lista sa mga reports
    public function index()
    {
        // Kukunin ang lahat ng reports, pinakabago muna
        $reports = Report::with('reporter')->latest()->get();
        return view('reports.index', compact('reports'));
    }

    // 2. Function para ipakita ang form
    public function create()
    {
        // Kini ang gi-usab nako: Gikuha nato ang tanang users gawas sa naka-login
        $users = User::where('id', '!=', Auth::id())->orderBy('name')->get(); 
        
        // Gipasa nato ang $users ngadto sa view gamit ang compact('users')
        return view('reports.create', compact('users'));
    }

    // 3. Function para i-save ang report
    public function store(Request $request)
    {
        // I-validate ang inputs
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body'  => 'required|string',
            'reported_user_id' => 'required|exists:users,id', 
        ]);

        // Pangitaon ang user nga gusto i-report base sa ID gikan sa form
        $reportedUser = User::findOrFail($validated['reported_user_id']);

        // Gamit ang Docket Facade
        Docket::report()
            ->about($reportedUser) // Kani ang gi-report
            ->from(Auth::user())   // Kani ang nag-file sa report
            ->title($validated['title'])
            ->body($validated['body'])
            ->create();

        return redirect()->route('reports.index')->with('success', 'Report submitted successfully!');
    }
}