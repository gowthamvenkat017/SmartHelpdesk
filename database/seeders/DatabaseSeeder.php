<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\Faq;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Super Admin (Global, no company_id)
        User::create([
            'name' => 'System Admin',
            'email' => 'admin@saas.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);

        // 2. Define Companies to seed
        $companiesData = [
            [
                'name' => 'TechCorp Solutions',
                'slug' => 'techcorp',
                'support_email' => 'support@techcorp.com',
                'faqs' => [
                    [
                        'question' => 'How to reset my Active Directory password?',
                        'answer' => 'You can reset your Active Directory password by visiting selfservice.techcorp.com and clicking on "Forgot Password" or contacting IT at ext 404.'
                    ],
                    [
                        'question' => 'How to request a software license?',
                        'answer' => 'Please submit a ticket under the software category on this portal, detailing the software name, version, and manager approval screenshot.'
                    ],
                    [
                        'question' => 'What is the corporate VPN server address?',
                        'answer' => 'The corporate VPN address is vpn.techcorp.com. You will need your hardware token and Active Directory credentials to log in.'
                    ]
                ]
            ],
            [
                'name' => 'FinBank Corporation',
                'slug' => 'finbank',
                'support_email' => 'support@finbank.com',
                'faqs' => [
                    [
                        'question' => 'How do I view my monthly banking statement?',
                        'answer' => 'Log into the FinBank customer portal, navigate to the Accounts dashboard, select "Statement History", and click download on the desired month.'
                    ],
                    [
                        'question' => 'What is the transaction limit for wire transfers?',
                        'answer' => 'For standard retail accounts, the online wire transfer limit is $50,000 per day. For higher amounts, please visit your local branch.'
                    ],
                    [
                        'question' => 'How do I report a lost debit card?',
                        'answer' => 'You can freeze your card instantly in the mobile app, or call our 24/7 hotline at 1-800-FIN-BANK to block it and order a replacement.'
                    ]
                ]
            ]
        ];

        foreach ($companiesData as $cData) {
            // Create Company
            $company = Company::create([
                'name' => $cData['name'],
                'slug' => $cData['slug'],
                'support_email' => $cData['support_email'],
            ]);

            // Bind company as current tenant for Eloquent Scope
            app()->instance('tenant', $company);

            // Create SLA Policies
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'low', 'response_time_hours' => 24]);
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'medium', 'response_time_hours' => 8]);
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'high', 'response_time_hours' => 2]);
            SlaPolicy::create(['company_id' => $company->id, 'priority' => 'critical', 'response_time_hours' => 1]);

            // Create Users
            $admin = User::create([
                'company_id' => $company->id,
                'name' => $company->name . ' Admin',
                'email' => 'admin@' . $cData['slug'] . '.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'api_token' => bin2hex(random_bytes(20)),
            ]);

            $agentA = User::create([
                'company_id' => $company->id,
                'name' => 'Agent A (' . $cData['slug'] . ')',
                'email' => 'agent.a@' . $cData['slug'] . '.com',
                'password' => Hash::make('password'),
                'role' => 'agent',
                'api_token' => bin2hex(random_bytes(20)),
            ]);

            $agentB = User::create([
                'company_id' => $company->id,
                'name' => 'Agent B (' . $cData['slug'] . ')',
                'email' => 'agent.b@' . $cData['slug'] . '.com',
                'password' => Hash::make('password'),
                'role' => 'agent',
                'api_token' => bin2hex(random_bytes(20)),
            ]);

            $customer = User::create([
                'company_id' => $company->id,
                'name' => 'Jane Doe (' . $cData['slug'] . ')',
                'email' => 'customer@' . $cData['slug'] . '.com',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'api_token' => bin2hex(random_bytes(20)),
            ]);

            // Create FAQs
            foreach ($cData['faqs'] as $faq) {
                Faq::create([
                    'company_id' => $company->id,
                    'question' => $faq['question'],
                    'answer' => $faq['answer'],
                ]);
            }

            // Create Tickets
            if ($cData['slug'] === 'techcorp') {
                // Ticket 1: Open, Critical, Assigned to Agent A
                $t1 = Ticket::create([
                    'company_id' => $company->id,
                    'ticket_number' => 1001,
                    'customer_id' => $customer->id,
                    'assigned_agent_id' => $agentA->id,
                    'subject' => 'Unable to access VPN',
                    'description' => "I've been trying to connect to the corporate VPN from home, but it keeps giving me a timeout error. I need to access the code repository urgently.",
                    'status' => 'open',
                    'priority' => 'critical',
                    'sla_due_at' => Carbon::now()->addHour(),
                    'sla_status' => 'active',
                ]);

                TicketReply::create([
                    'company_id' => $company->id,
                    'ticket_id' => $t1->id,
                    'user_id' => $customer->id,
                    'message' => "Any updates on this? I've been waiting for 15 minutes.",
                    'is_internal' => false,
                ]);

                // Ticket 2: In Progress, Medium, Assigned to Agent B
                $t2 = Ticket::create([
                    'company_id' => $company->id,
                    'ticket_number' => 1002,
                    'customer_id' => $customer->id,
                    'assigned_agent_id' => $agentB->id,
                    'subject' => 'Requesting IntelliJ License',
                    'description' => 'I need an IntelliJ IDEA license for my new project. My manager approved the budget.',
                    'status' => 'in_progress',
                    'priority' => 'medium',
                    'sla_due_at' => Carbon::now()->addHours(8),
                    'sla_status' => 'active',
                ]);

                TicketReply::create([
                    'company_id' => $company->id,
                    'ticket_id' => $t2->id,
                    'user_id' => $agentB->id,
                    'message' => 'Hi Jane, I have received your request and am verifying the approval. I will generate the license key shortly.',
                    'is_internal' => false,
                ]);

                TicketReply::create([
                    'company_id' => $company->id,
                    'ticket_id' => $t2->id,
                    'user_id' => $agentB->id,
                    'message' => 'Manager approved via Slack. Waiting for procurement team to release the budget.',
                    'is_internal' => true,
                ]);

                // Ticket 3: Resolved, Low, Assigned to Agent A
                $t3 = Ticket::create([
                    'company_id' => $company->id,
                    'ticket_number' => 1003,
                    'customer_id' => $customer->id,
                    'assigned_agent_id' => $agentA->id,
                    'subject' => 'Office printer not working',
                    'description' => 'The printer in Floor 3, Block B is jammed and showing error 304.',
                    'status' => 'resolved',
                    'priority' => 'low',
                    'sla_due_at' => Carbon::now()->addHours(24),
                    'sla_status' => 'fulfilled',
                ]);

                TicketReply::create([
                    'company_id' => $company->id,
                    'ticket_id' => $t3->id,
                    'user_id' => $agentA->id,
                    'message' => 'The jam has been cleared and the rollers have been cleaned. Please try printing now.',
                    'is_internal' => false,
                ]);

                TicketReply::create([
                    'company_id' => $company->id,
                    'ticket_id' => $t3->id,
                    'user_id' => $customer->id,
                    'message' => 'Works perfectly now, thank you!',
                    'is_internal' => false,
                ]);

            } else {
                // FinBank Tickets
                // Ticket 1: Open, High, Assigned to Agent A
                $t1 = Ticket::create([
                    'company_id' => $company->id,
                    'ticket_number' => 1001,
                    'customer_id' => $customer->id,
                    'assigned_agent_id' => $agentA->id,
                    'subject' => 'Double transaction charge on debit card',
                    'description' => 'I was charged twice for my supermarket purchase of $45.20. Please reverse the duplicate charge.',
                    'status' => 'open',
                    'priority' => 'high',
                    'sla_due_at' => Carbon::now()->addHours(2),
                    'sla_status' => 'active',
                ]);
            }
        }

        // Unbind tenant after seeding
        app()->offsetUnset('tenant');
    }
}
