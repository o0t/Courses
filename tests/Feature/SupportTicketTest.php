<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'member'] as $role) {
            Role::findOrCreate($role);
        }
    }

    public function test_member_opens_a_ticket_and_admin_replies(): void
    {
        $member = User::factory()->create()->assignRole('member');
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($member)->post(route('report.store'), ['title' => 'Video does not play', 'description' => 'The first lesson video stays black.'])
            ->assertRedirect();
        $report = Report::firstOrFail();
        $this->assertSame(Report::STATUS_OPEN, $report->status);

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('Video does not play');
        $this->actingAs($admin)->post(route('admin.reports.reply', $report), ['body' => 'Please refresh and try again.'])->assertRedirect();
        $this->assertSame(Report::STATUS_ANSWERED, $report->fresh()->status);

        $this->actingAs($member)->get(route('report.show', $report))->assertOk()->assertSee('Please refresh and try again.');
        $this->actingAs($member)->post(route('report.reply', $report), ['body' => 'Still black.'])->assertRedirect();
        $this->assertSame(Report::STATUS_OPEN, $report->fresh()->status);

        $this->actingAs($member)->put(route('report.resolve', $report))->assertRedirect();
        $this->assertSame(Report::STATUS_RESOLVED, $report->fresh()->status);
        $this->assertSame(2, $report->messages()->count());
    }

    public function test_members_cannot_see_other_members_tickets(): void
    {
        $owner = User::factory()->create()->assignRole('member');
        $other = User::factory()->create()->assignRole('member');
        $report = Report::create(['user_id' => $owner->id, 'title' => 'Private', 'description' => 'Only mine to read.', 'status' => 'open']);

        $this->actingAs($other)->get(route('report.show', $report))->assertForbidden();
        $this->actingAs($other)->post(route('report.reply', $report), ['body' => 'Hello'])->assertForbidden();
        $this->actingAs($other)->get(route('admin.reports.show', $report))->assertForbidden();
    }
}
