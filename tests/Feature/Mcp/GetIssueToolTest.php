<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\ZerrorsServer;
use App\Mcp\Tools\GetIssueTool;
use App\Mcp\Tools\ListIssuesTool;
use App\Models\FaultIssue;
use App\Models\FaultProject;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetIssueToolTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_get_the_issue_details(): void
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => 'member']);
        $issue = FaultIssue::factory()->create([
            'fault_project_id' => FaultProject::factory()->create(['organization_id' => $organization->id])->id,
            'title' => 'Undefined variable $foo',
        ]);

        ZerrorsServer::actingAs($user)->tool(GetIssueTool::class, ['id' => $issue->id])
            ->assertOk()
            ->assertSee('Undefined variable $foo');
    }

    public function test_issues_of_other_organizations_are_hidden(): void
    {
        $issue = FaultIssue::factory()->create(['title' => 'Secret failure']);

        ZerrorsServer::actingAs(User::factory()->create())->tool(GetIssueTool::class, ['id' => $issue->id])
            ->assertHasErrors()
            ->assertDontSee('Secret failure');
    }

    public function test_issues_are_listed_only_from_the_users_organizations(): void
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => 'member']);
        $project = FaultProject::factory()->create(['organization_id' => $organization->id]);
        FaultIssue::factory()->create(['fault_project_id' => $project->id, 'title' => 'Mine open']);
        FaultIssue::factory()->create(['fault_project_id' => $project->id, 'title' => 'Mine resolved', 'status' => 'resolved']);
        FaultIssue::factory()->create(['title' => 'Other org failure']);

        ZerrorsServer::actingAs($user)->tool(ListIssuesTool::class, [])
            ->assertOk()
            ->assertSee('Mine open')
            ->assertDontSee(['Mine resolved', 'Other org failure']);
    }

    public function test_the_mcp_endpoint_requires_an_oauth_token(): void
    {
        $this->postJson('/mcp', [])->assertUnauthorized();
    }
}
