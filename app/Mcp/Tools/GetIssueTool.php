<?php

namespace App\Mcp\Tools;

use App\Models\FaultIssue;
use App\Support\Ai\IssueAnalyzer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get an error caught by zerrors: its exception, message, context and latest stack trace, plus the AI analysis when there is one.')]
class GetIssueTool extends Tool
{
    public function handle(Request $request, IssueAnalyzer $analyzer): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        // Scoped to the user's organizations: missing and forbidden ids give the same answer.
        $issue = FaultIssue::query()
            ->whereKey($data['id'])
            ->whereHas('project.organization.users', fn ($users) => $users->whereKey($request->user()?->getAuthIdentifier()))
            ->first();

        if (! $issue) {
            return Response::error("No issue #{$data['id']} found in your organizations.");
        }

        $text = $analyzer->describe($issue);

        if ($issue->ai_analysis) {
            $text .= "\n\nAI analysis:\n".$issue->ai_analysis;
        }

        return Response::text($text);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The zerrors issue id.')->required(),
        ];
    }
}
