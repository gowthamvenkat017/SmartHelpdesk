<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Console\Command;
use Carbon\Carbon;

class CheckSlaBreach extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:check-sla';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Check all active tickets across all tenants for SLA breaches and trigger alerts.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        // Query active tickets past their SLA deadline (bypassing TenantScope for global review)
        $breachedTickets = Ticket::withoutGlobalScopes()
            ->whereIn('status', ['open', 'in_progress'])
            ->where('sla_status', 'active')
            ->where('sla_due_at', '<', $now)
            ->get();

        $count = $breachedTickets->count();

        if ($count === 0) {
            $this->info('No SLA breaches detected.');
            return;
        }

        foreach ($breachedTickets as $ticket) {
            $ticket->sla_status = 'breached';
            $ticket->save();

            // Send notification to agents and admins of that specific company (bypassing TenantScope lookup)
            $agents = User::withoutGlobalScopes()
                ->where('company_id', $ticket->company_id)
                ->whereIn('role', ['admin', 'agent'])
                ->get();

            $msg = "⚠️ SLA BREACH: Ticket #{$ticket->ticket_number} ('{$ticket->subject}') has breached its SLA response deadline!";
            
            foreach ($agents as $agent) {
                $agent->notify(new TicketNotification($msg, $ticket->id));
            }

            $this->warn("Ticket #{$ticket->ticket_number} (Tenant ID: {$ticket->company_id}) marked as breached.");
        }

        $this->info("Completed check. {$count} tickets marked as breached.");
    }
}
