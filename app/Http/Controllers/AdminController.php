<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Models\Company;
use App\Jobs\ProcessInboundEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Display the Admin Reports & Dashboard.
     */
    public function dashboard()
    {
        // Totals
        $totalTickets = Ticket::count();
        $openTickets = Ticket::whereIn('status', ['open', 'in_progress'])->count();
        $resolvedTickets = Ticket::where('status', 'resolved')->count();
        $breachedTickets = Ticket::where('sla_status', 'breached')->count();

        // Priority breakdown for Chart.js
        $priorities = Ticket::select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();
            
        $priorityStats = [
            'low' => $priorities['low'] ?? 0,
            'medium' => $priorities['medium'] ?? 0,
            'high' => $priorities['high'] ?? 0,
            'critical' => $priorities['critical'] ?? 0,
        ];

        // Agent performance: Tickets assigned vs resolved
        // Users role = agent
        $agents = User::where('role', 'agent')
            ->withCount([
                'agentTickets as total_assigned',
                'agentTickets as total_resolved' => function ($query) {
                    $query->whereIn('status', ['resolved', 'closed']);
                }
            ])->get();

        return view('admin.dashboard', compact(
            'totalTickets', 
            'openTickets', 
            'resolvedTickets', 
            'breachedTickets',
            'priorityStats',
            'agents'
        ));
    }

    /**
     * Show the Email Integration Simulator form.
     */
    public function simulator()
    {
        $companies = Company::all();
        // Check for any pending queued jobs in jobs database table
        $pendingJobs = DB::table('jobs')->count();
        
        return view('admin.simulator', compact('companies', 'pendingJobs'));
    }

    /**
     * Dispatch the ProcessInboundEmail job to simulate email arrival.
     */
    public function simulateEmail(Request $request)
    {
        $request->validate([
            'sender_email' => 'required|email',
            'sender_name' => 'required|string|max:100',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'support_email' => 'required|email',
        ]);

        // Dispatch background Queue Job!
        ProcessInboundEmail::dispatch(
            $request->sender_email,
            $request->sender_name,
            $request->subject,
            $request->body,
            $request->support_email
        );

        return redirect()->route('admin.simulator')->with('success', 'Email received! Inbound process job has been dispatched to the queue database table.');
    }

    /**
     * Run queue:work to process pending jobs once.
     */
    public function processQueue()
    {
        // Run the queue worker for 1 job
        Artisan::call('queue:work', [
            '--once' => true,
        ]);

        return redirect()->route('admin.simulator')->with('success', 'Queue worker executed successfully! Check your tickets dashboard to see if the ticket is now created.');
    }
}
