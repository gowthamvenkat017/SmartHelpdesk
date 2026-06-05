<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Models\SlaPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class SuperAdminController extends Controller
{
    /**
     * List all companies (Tenants) for Super Admin.
     */
    public function companies()
    {
        $companies = Company::withCount(['users', 'tickets'])->get();
        return view('superadmin.companies', compact('companies'));
    }

    /**
     * Store a new Tenant Company and auto-provision defaults.
     */
    public function storeCompany(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|unique:companies,slug|alpha_dash',
            'support_email' => 'required|email|unique:companies,support_email',
        ]);

        DB::transaction(function () use ($request) {
            // 1. Create Company
            $company = Company::create([
                'name' => $request->name,
                'slug' => strtolower($request->slug),
                'support_email' => strtolower($request->support_email),
            ]);

            // 2. Create Default SLA Policies
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'low', 'response_time_hours' => 24]);
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'medium', 'response_time_hours' => 8]);
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'high', 'response_time_hours' => 2]);
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'critical', 'response_time_hours' => 1]);

            // 3. Create Default Tenant Admin User
            User::create([
                'company_id' => $company->id,
                'name' => $company->name . ' Admin',
                'email' => 'admin@' . $company->slug . '.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'api_token' => bin2hex(random_bytes(20)),
            ]);
        });

        return back()->with('success', "Company '{$request->name}' provisioned successfully! Admin account created: admin@{$request->slug}.com (password: password)");
    }
}
