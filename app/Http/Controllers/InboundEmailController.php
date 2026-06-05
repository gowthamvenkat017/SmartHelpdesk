<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Models\Ticket;
use App\Models\SlaPolicy;
use App\Jobs\ProcessInboundEmail;
use App\Notifications\TicketNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class InboundEmailController extends Controller
{
    /**
     * Webhook to receive inbound emails.
     * POST /api/inbound-email
     */
    public function inboundEmail(Request $request)
    {
        $request->validate([
            'sender_email' => 'required|email',
            'sender_name' => 'required|string',
            'subject' => 'required|string',
            'body' => 'required|string',
            'support_email' => 'required|email',
        ]);

        // Dispatch background Queue Job
        ProcessInboundEmail::dispatch(
            $request->sender_email,
            $request->sender_name,
            $request->subject,
            $request->body,
            $request->support_email
        );

        return response()->json([
            'success' => true,
            'message' => 'Inbound email job queued successfully.'
        ], 202);
    }

    /**
     * Authenticated API to create a ticket.
     * POST /api/{tenant_slug}/tickets
     */
    public function createTicket(Request $request, $tenant_slug)
    {
        // 1. Resolve Company
        $company = Company::where('slug', $tenant_slug)->first();
        if (!$company) {
            return response()->json(['error' => 'Company tenant not found.'], 404);
        }

        // 2. Validate API Token (Bearer Token)
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json(['error' => 'Authorization token is missing.'], 401);
        }

        $user = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('api_token', $token)
            ->first();

        if (!$user) {
            return response()->json(['error' => 'Invalid API token or unauthorized tenant access.'], 401);
        }

        // 3. Validate Request Payload
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
        ]);

        // Bind company as current tenant for Eloquent Scope
        app()->instance('tenant', $company);

        // 4. Calculate ticket parameters
        $maxTicketNo = Ticket::max('ticket_number');
        $ticketNumber = $maxTicketNo ? $maxTicketNo + 1 : 1001;

        $slaPolicy = SlaPolicy::where('priority', $request->priority)->first();
        $hours = $slaPolicy ? $slaPolicy->response_time_hours : 24;
        $slaDueAt = Carbon::now()->addHours($hours);

        // 5. Create Ticket
        $ticket = Ticket::create([
            'ticket_number' => $ticketNumber,
            'customer_id' => $user->id, // Created under user matching the API Token
            'subject' => $request->subject,
            'description' => $request->description,
            'status' => 'open',
            'priority' => $request->priority,
            'sla_due_at' => $slaDueAt,
            'sla_status' => 'active',
        ]);

        // 6. Notify Team
        $agents = User::whereIn('role', ['admin', 'agent'])->get();
        $msg = "New ticket #{$ticketNumber} created via API by {$user->name}";
        foreach ($agents as $agent) {
            $agent->notify(new TicketNotification($msg, $ticket->id));
        }

        return response()->json([
            'success' => true,
            'message' => 'Ticket created successfully via API.',
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'priority' => $ticket->priority,
                'status' => $ticket->status,
                'sla_due_at' => $ticket->sla_due_at->toIso8601String(),
            ]
        ], 201);
    }
}
