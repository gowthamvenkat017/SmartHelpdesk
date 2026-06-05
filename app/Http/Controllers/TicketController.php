<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\Attachment;
use App\Models\SlaPolicy;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    /**
     * Display a listing of tickets for Agents/Admins.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Query scoped automatically by TenantScope
        $query = Ticket::with(['customer', 'agent']);

        // Agents see assigned tickets by default, admins see all
        if ($user->isAgent()) {
            $query->where('assigned_agent_id', $user->id);
        }

        // Apply Priority sorting (Critical first, then High, Medium, Low)
        // Then by creation date
        $tickets = $query->orderByRaw("CASE 
            WHEN priority = 'critical' THEN 1 
            WHEN priority = 'high' THEN 2 
            WHEN priority = 'medium' THEN 3 
            WHEN priority = 'low' THEN 4 
            END ASC")
            ->orderBy('created_at', 'desc')
            ->get();

        // Get list of agents in the same company for assignment dropdown
        $agents = User::where('role', 'agent')->get();

        return view('tickets.index', compact('tickets', 'agents'));
    }

    /**
     * Display a listing of tickets for the Customer.
     */
    public function customerTickets()
    {
        $tickets = Ticket::with(['agent'])
            ->where('customer_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('tickets.customer_index', compact('tickets'));
    }

    /**
     * Show the ticket creation form.
     */
    public function create()
    {
        return view('tickets.create');
    }

    /**
     * Store a newly created ticket.
     */
    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
            'attachments.*' => 'nullable|file|max:5120', // Max 5MB per file
        ]);

        // Get next tenant-specific ticket number
        $maxTicketNo = Ticket::max('ticket_number');
        $ticketNumber = $maxTicketNo ? $maxTicketNo + 1 : 1001;

        // Calculate SLA due date
        $slaPolicy = SlaPolicy::where('priority', $request->priority)->first();
        $hours = $slaPolicy ? $slaPolicy->response_time_hours : 24;
        $slaDueAt = Carbon::now()->addHours($hours);

        // Create Ticket
        $ticket = Ticket::create([
            'ticket_number' => $ticketNumber,
            'customer_id' => auth()->id(),
            'subject' => $request->subject,
            'description' => $request->description,
            'status' => 'open',
            'priority' => $request->priority,
            'sla_due_at' => $slaDueAt,
            'sla_status' => 'active',
        ]);

        // Handle File Attachments
        if ($request->hasFile('attachments')) {
            // Ensure uploads directory exists
            if (!file_exists(public_path('uploads'))) {
                mkdir(public_path('uploads'), 0777, true);
            }

            foreach ($request->file('attachments') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $fileName);

                Attachment::create([
                    'ticket_id' => $ticket->id,
                    'file_path' => 'uploads/' . $fileName,
                    'file_name' => $file->getClientOriginalName(),
                ]);
            }
        }

        // Notify Admins & Agents
        $agents = User::whereIn('role', ['admin', 'agent'])->get();
        $msg = "New ticket #{$ticketNumber} created by " . auth()->user()->name;
        foreach ($agents as $agent) {
            $agent->notify(new TicketNotification($msg, $ticket->id));
        }

        return redirect()->route('customer.tickets')->with('success', "Ticket #{$ticketNumber} has been created successfully!");
    }

    /**
     * Display the ticket details.
     */
    public function show($id)
    {
        $user = auth()->user();
        $ticket = Ticket::with(['customer', 'agent', 'attachments'])->findOrFail($id);

        // Security check: Customer can only view their own tickets
        if ($user->isCustomer() && $ticket->customer_id !== $user->id) {
            abort(403, 'Unauthorized access.');
        }

        // Retrieve replies. Customers shouldn't see internal notes.
        $repliesQuery = TicketReply::with(['user', 'attachments'])->where('ticket_id', $ticket->id);
        if ($user->isCustomer()) {
            $repliesQuery->where('is_internal', false);
        }
        $replies = $repliesQuery->orderBy('created_at', 'asc')->get();

        return view('tickets.show', compact('ticket', 'replies'));
    }

    /**
     * Handle adding replies to a ticket.
     */
    public function reply(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
            'is_internal' => 'nullable|boolean',
            'attachments.*' => 'nullable|file|max:5120',
        ]);

        $user = auth()->user();
        $ticket = Ticket::findOrFail($id);

        // Security check: Customer can only reply to their own tickets
        if ($user->isCustomer() && $ticket->customer_id !== $user->id) {
            abort(403, 'Unauthorized access.');
        }

        $isInternal = $request->boolean('is_internal') && !$user->isCustomer();

        // SLA fulfillment check: If an agent/admin writes the first external reply
        if (!$user->isCustomer() && !$isInternal) {
            $firstAgentReply = TicketReply::where('ticket_id', $ticket->id)
                ->where('is_internal', false)
                ->whereHas('user', function ($query) {
                    $query->whereIn('role', ['admin', 'agent']);
                })->count() === 0;

            if ($firstAgentReply && $ticket->sla_status === 'active') {
                if (Carbon::now()->gt($ticket->sla_due_at)) {
                    $ticket->sla_status = 'breached';
                } else {
                    $ticket->sla_status = 'fulfilled';
                }
                $ticket->save();
            }
        }

        // Create Reply
        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => $request->message,
            'is_internal' => $isInternal,
        ]);

        // Handle File Attachments
        if ($request->hasFile('attachments')) {
            if (!file_exists(public_path('uploads'))) {
                mkdir(public_path('uploads'), 0777, true);
            }

            foreach ($request->file('attachments') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $fileName);

                Attachment::create([
                    'ticket_id' => $ticket->id,
                    'ticket_reply_id' => $reply->id,
                    'file_path' => 'uploads/' . $fileName,
                    'file_name' => $file->getClientOriginalName(),
                ]);
            }
        }

        // Notifications
        if ($user->isCustomer()) {
            // Notify assigned agent or admin
            if ($ticket->assigned_agent_id) {
                $agent = User::find($ticket->assigned_agent_id);
                $agent->notify(new TicketNotification("Customer replied to Ticket #{$ticket->ticket_number}", $ticket->id));
            } else {
                $admins = User::where('role', 'admin')->get();
                foreach ($admins as $admin) {
                    $admin->notify(new TicketNotification("Customer replied to unassigned Ticket #{$ticket->ticket_number}", $ticket->id));
                }
            }
        } else {
            // Agent/Admin replied
            if (!$isInternal) {
                // Notify Customer
                $customer = User::find($ticket->customer_id);
                $customer->notify(new TicketNotification("Support Agent replied to your Ticket #{$ticket->ticket_number}", $ticket->id));
            }
        }

        return redirect()->route('tickets.show', $ticket->id)->with('success', 'Reply posted successfully!');
    }

    /**
     * Admin/Agent assigns a ticket to an agent.
     */
    public function assignAgent(Request $request, $id)
    {
        $request->validate([
            'assigned_agent_id' => 'nullable|exists:users,id',
        ]);

        $ticket = Ticket::findOrFail($id);
        $ticket->assigned_agent_id = $request->assigned_agent_id;
        $ticket->save();

        if ($request->assigned_agent_id) {
            $agent = User::find($request->assigned_agent_id);
            $agent->notify(new TicketNotification("You have been assigned Ticket #{$ticket->ticket_number}", $ticket->id));
            
            // Notify customer
            $customer = User::find($ticket->customer_id);
            $customer->notify(new TicketNotification("Agent {$agent->name} has been assigned to your Ticket #{$ticket->ticket_number}", $ticket->id));
        }

        return back()->with('success', 'Ticket assignment updated successfully!');
    }

    /**
     * Agent/Admin changes ticket status.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
        ]);

        $ticket = Ticket::findOrFail($id);
        $ticket->status = $request->status;
        $ticket->save();

        // Notify customer
        $customer = User::find($ticket->customer_id);
        $customer->notify(new TicketNotification("Status of your Ticket #{$ticket->ticket_number} updated to " . ucwords(str_replace('_', ' ', $request->status)), $ticket->id));

        return back()->with('success', 'Ticket status updated successfully!');
    }
}
