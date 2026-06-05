<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Show the login page for a specific tenant.
     */
    public function showLogin($tenant_slug)
    {
        $company = Company::where('slug', $tenant_slug)->firstOrFail();
        return view('auth.login', compact('company'));
    }

    /**
     * Handle authentication for a specific tenant.
     */
    public function login(Request $request, $tenant_slug)
    {
        $company = Company::where('slug', $tenant_slug)->firstOrFail();

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Find user first to verify they belong to this company
        $user = User::withoutGlobalScopes()->where('email', $credentials['email'])->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Invalid credentials.']);
        }

        // Cross-tenant protection: Check if user belongs to this tenant
        if ($user->company_id !== $company->id) {
            return back()->withErrors(['email' => 'You do not belong to this tenant portal.']);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Redirect based on role
            return $this->redirectUser($user);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    /**
     * Handle login via Demo switch.
     */
    public function demoLogin(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        
        $user = User::withoutGlobalScopes()->where('email', $request->email)->first();

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            return $this->redirectUser($user);
        }

        return redirect()->route('landing')->with('error', 'Demo user not found.');
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    /**
     * Helper to redirect users based on role.
     */
    private function redirectUser($user)
    {
        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.companies')->with('success', 'Logged in as Super Admin');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('success', 'Welcome to the Admin Dashboard!');
        }

        if ($user->isAgent()) {
            return redirect()->route('tickets.index')->with('success', 'Welcome, Agent!');
        }

        if ($user->isCustomer()) {
            return redirect()->route('customer.tickets')->with('success', 'Welcome to the Customer Portal!');
        }

        return redirect()->route('landing');
    }
}
