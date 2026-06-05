<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\User;
use App\Models\Ticket;
use App\Models\SlaPolicy;
use App\Notifications\TicketNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessInboundEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $senderEmail;
    public $senderName;
    public $subject;
    public $body;
    public $supportEmail;

    /**
     * Create a new job instance.
     */
    public function __construct(string $senderEmail, string $senderName, string $subject, string $body, string $supportEmail)
    {
        $this->senderEmail = $senderEmail;
        $this->senderName = $senderName;
        $this->subject = $subject;
        $this->body = $body;
        $this->supportEmail = $supportEmail;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // 1. Resolve Company (Tenant)
        $company = Company::where('support_email', $this->supportEmail)->first();
        if (!$company) {
            Log::error("ProcessInboundEmail: Company not found for support email {$this->supportEmail}");
            return;
        }

        // Set tenant context for this background execution
        app()->instance('tenant', $company);

        // 2. Find or Create Customer (Bypassing global TenantScope since lookup is global)
        $customer = User::withoutGlobalScopes()->where('email', $this->senderEmail)->first();
        if (!$customer) {
            $customer = User::create([
                'company_id' => $company->id,
                'name' => $this->senderName,
                'email' => $this->senderEmail,
                'password' => Hash::make('password'),
                'role' => 'customer',
                'api_token' => bin2hex(random_bytes(20)),
            ]);
        }

        // 3. Get next ticket number for this tenant
        $maxTicketNo = Ticket::withoutGlobalScopes()->where('company_id', $company->id)->max('ticket_number');
        $ticketNumber = $maxTicketNo ? $maxTicketNo + 1 : 1001;

        // Determine priority based on subject keywords
        $priority = 'low';
        $subjectLower = strtolower($this->subject);
        if (str_contains($subjectLower, 'critical') || str_contains($subjectLower, 'urgent') || str_contains($subjectLower, 'emergency')) {
            $priority = 'critical';
        } elseif (str_contains($subjectLower, 'important') || str_contains($subjectLower, 'error') || str_contains($subjectLower, 'payment')) {
            $priority = 'high';
        } elseif (str_contains($subjectLower, 'issue') || str_contains($subjectLower, 'bug')) {
            $priority = 'medium';
        }

        // Fetch SLA policy
        $slaPolicy = SlaPolicy::where('priority', $priority)->first();
        $hours = $slaPolicy ? $slaPolicy->response_time_hours : 24;
        $slaDueAt = Carbon::now()->addHours($hours);

        // 4. Create Ticket
        $ticket = Ticket::create([
            'company_id' => $company->id,
            'ticket_number' => $ticketNumber,
            'customer_id' => $customer->id,
            'subject' => $this->subject,
            'description' => $this->body,
            'status' => 'open',
            'priority' => $priority,
            'sla_due_at' => $slaDueAt,
            'sla_status' => 'active',
        ]);

        // 5. Notify Company Admins and Agents
        $agents = User::whereIn('role', ['admin', 'agent'])->get();
        $notificationMsg = "New ticket #{$ticketNumber} via Email: '{$this->subject}'";
        
        foreach ($agents as $agent) {
            $agent->notify(new TicketNotification($notificationMsg, $ticket->id));
        }

        Log::info("ProcessInboundEmail: Created ticket #{$ticketNumber} for {$company->name} via email.");
    }
}
