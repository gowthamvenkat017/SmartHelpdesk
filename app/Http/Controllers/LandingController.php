<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    /**
     * Display the landing page with portal selection.
     */
    public function index()
    {
        $companies = Company::all();
        
        return view('landing', compact('companies'));
    }
}
