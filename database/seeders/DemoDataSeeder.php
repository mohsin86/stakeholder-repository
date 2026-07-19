<?php

namespace Database\Seeders;

use App\Models\Stakeholder;
use App\Models\StakeholderCategory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * One example stakeholder and one linked task per demo category, owned by
     * the demo user, so a fresh login has something real to look at.
     */
    public function run(): void
    {
        $demoUser = User::where('email', 'demo@example.com')->first();

        if (! $demoUser) {
            return;
        }

        foreach ($this->categories() as $categoryData) {
            $category = StakeholderCategory::query()->updateOrCreate(
                ['name' => $categoryData['name']],
                ['description' => $categoryData['description']],
            );

            $stakeholder = Stakeholder::query()->updateOrCreate(
                ['email' => $categoryData['stakeholder']['email']],
                [
                    'stakeholder_category_id' => $category->id,
                    ...$categoryData['stakeholder'],
                ],
            );

            Task::query()->updateOrCreate(
                ['user_id' => $demoUser->id, 'title' => $categoryData['task']['title']],
                [
                    'stakeholder_id' => $stakeholder->id,
                    ...$categoryData['task'],
                ],
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categories(): array
    {
        return [
            [
                'name' => 'Vendors',
                'description' => 'Suppliers and contractors the business buys goods or services from.',
                'stakeholder' => [
                    'name' => 'David Okafor',
                    'organization' => 'Northbridge Supplies',
                    'title' => 'Account Manager',
                    'phone' => '+1-555-0198',
                    'email' => 'd.okafor@northbridge.com',
                    'address' => '88 Harbor Road, Portside',
                    'likes' => 'Clear purchase order timelines',
                    'dislikes' => 'Rush orders without lead time',
                    'expectations' => 'On-time payment',
                    'requirements' => '30-day payment terms',
                    'influence_level' => 'medium',
                    'interest_level' => 'medium',
                    'communication_preference' => 'Phone',
                    'notes' => 'Primary supplier for packaging materials.',
                    'is_active' => true,
                ],
                'task' => [
                    'title' => 'Renew vendor contract',
                    'description' => 'Review and sign renewal terms before the current contract lapses.',
                    'resource_url' => 'https://drive.google.com/file/d/vendor-contract-draft',
                    'due_at' => now()->addDays(20),
                    'remind_before_minutes' => 4320,
                ],
            ],
            [
                'name' => 'Investors',
                'description' => 'Individuals and firms with a financial stake in the business.',
                'stakeholder' => [
                    'name' => 'Sarah Chen',
                    'organization' => 'Meridian Capital',
                    'title' => 'Managing Partner',
                    'phone' => '+1-555-0142',
                    'email' => 'sarah.chen@meridiancap.com',
                    'address' => '500 Finance Way, New York',
                    'likes' => 'Advance notice before quarterly updates',
                    'dislikes' => 'Last-minute changes to reporting dates',
                    'expectations' => 'Transparent, timely reporting',
                    'requirements' => 'Monthly board update summary',
                    'influence_level' => 'high',
                    'interest_level' => 'high',
                    'communication_preference' => 'Email',
                    'notes' => 'Lead investor, holds a board observer seat.',
                    'is_active' => true,
                ],
                'task' => [
                    'title' => 'Send Q3 investor update',
                    'description' => 'Prepare and email the quarterly performance summary.',
                    'resource_url' => 'https://drive.google.com/drive/folders/investor-q3-report',
                    'due_at' => now()->addDays(15),
                    'remind_before_minutes' => 1440,
                ],
            ],
            [
                'name' => 'Employees',
                'description' => 'Internal staff whose work and wellbeing the business is responsible for.',
                'stakeholder' => [
                    'name' => 'James Whitfield',
                    'organization' => 'Operations Department',
                    'title' => 'Senior Operations Lead',
                    'phone' => '+1-555-0311',
                    'email' => 'james.whitfield@company.example',
                    'address' => null,
                    'likes' => 'Clear priorities and quarterly goals',
                    'dislikes' => 'Last-minute schedule changes',
                    'expectations' => 'Regular one-on-one feedback',
                    'requirements' => 'Quarterly performance review',
                    'influence_level' => 'medium',
                    'interest_level' => 'high',
                    'communication_preference' => 'In-person',
                    'notes' => 'Key point of contact for daily operations.',
                    'is_active' => true,
                ],
                'task' => [
                    'title' => 'Conduct quarterly performance review',
                    'description' => 'One-on-one review covering the last quarter\'s goals.',
                    'resource_url' => null,
                    'due_at' => now()->addDays(10),
                    'remind_before_minutes' => 1440,
                ],
            ],
            [
                'name' => 'Partners',
                'description' => 'Businesses the company collaborates with on joint initiatives.',
                'stakeholder' => [
                    'name' => 'Elena Petrova',
                    'organization' => 'Skyline Alliance Partners',
                    'title' => 'Partnership Director',
                    'phone' => '+1-555-0276',
                    'email' => 'elena.petrova@skylinealliance.example',
                    'address' => '12 Alliance Plaza, Metro City',
                    'likes' => 'Joint marketing opportunities',
                    'dislikes' => 'Delayed communication on co-branded campaigns',
                    'expectations' => 'Quarterly partnership review meeting',
                    'requirements' => 'Signed partnership agreement renewed annually',
                    'influence_level' => 'high',
                    'interest_level' => 'medium',
                    'communication_preference' => 'Email',
                    'notes' => 'Strategic co-marketing partner since 2024.',
                    'is_active' => true,
                ],
                'task' => [
                    'title' => 'Schedule quarterly partnership review',
                    'description' => 'Book time with Elena to review joint campaign performance.',
                    'resource_url' => null,
                    'due_at' => now()->addDays(25),
                    'remind_before_minutes' => 2880,
                ],
            ],
            [
                'name' => 'Regulators',
                'description' => 'Government and oversight bodies the business must stay compliant with.',
                'stakeholder' => [
                    'name' => 'Maria Lopez',
                    'organization' => 'City Trade Bureau',
                    'title' => 'Compliance Officer',
                    'phone' => '+1-555-0223',
                    'email' => 'mlopez@citytrade.gov',
                    'address' => '1 Bureau Plaza, City Hall District',
                    'likes' => 'Complete documentation on first submission',
                    'dislikes' => 'Incomplete or late filings',
                    'expectations' => 'Full regulatory compliance',
                    'requirements' => 'Quarterly compliance filing',
                    'influence_level' => 'high',
                    'interest_level' => 'low',
                    'communication_preference' => 'Email',
                    'notes' => 'Handles all filings for this jurisdiction.',
                    'is_active' => true,
                ],
                'task' => [
                    'title' => 'Submit quarterly compliance filing',
                    'description' => 'File the required quarterly compliance report.',
                    'resource_url' => 'https://drive.google.com/file/d/compliance-filing-q3',
                    'due_at' => now()->addDays(30),
                    'remind_before_minutes' => 2880,
                ],
            ],
            [
                'name' => 'Community',
                'description' => 'Local residents and organizations affected by the business\'s presence.',
                'stakeholder' => [
                    'name' => 'Tomas Rivera',
                    'organization' => 'Riverside Community Council',
                    'title' => 'Community Liaison',
                    'phone' => '+1-555-0389',
                    'email' => 'tomas.rivera@riversidecouncil.example',
                    'address' => '45 Riverside Ave, Riverside District',
                    'likes' => 'Sponsorship of local events',
                    'dislikes' => 'Lack of advance notice for operations affecting the area',
                    'expectations' => 'Transparent communication about local impact',
                    'requirements' => 'Annual community impact report',
                    'influence_level' => 'medium',
                    'interest_level' => 'medium',
                    'communication_preference' => 'Phone',
                    'notes' => 'Organizes the annual neighborhood town hall.',
                    'is_active' => true,
                ],
                'task' => [
                    'title' => 'Prepare annual community impact report',
                    'description' => 'Summarize the year\'s local hiring, sponsorships, and outreach.',
                    'resource_url' => null,
                    'due_at' => now()->addDays(45),
                    'remind_before_minutes' => 4320,
                ],
            ],
        ];
    }
}
