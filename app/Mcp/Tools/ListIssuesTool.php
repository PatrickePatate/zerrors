<?php

namespace App\Mcp\Tools;

use App\Models\FaultIssue;
use App\Models\FaultProject;
use App\Support\Database\ContainsSearch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List errors caught by zerrors in the projects of your organizations, most recently seen first. Use get-issue with an id for the details.')]
class ListIssuesTool extends Tool
{
    public function handle(Request $request): Response
    {
        $filters = $request->validate([
            'project' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['unresolved', 'resolved', 'ignored'])],
            'q' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = FaultIssue::query()
            ->whereHas('project', function (Builder $projects) use ($request, $filters): void {
                $projects->whereHas('organization.users', fn (Builder $users) => $users->whereKey($request->user()?->getAuthIdentifier()));

                if (! empty($filters['project'])) {
                    $projects->where('slug', $filters['project']);
                }
            })
            ->where('status', $filters['status'] ?? 'unresolved')
            ->orderByDesc('last_seen_at');

        if (! empty($filters['q'])) {
            ContainsSearch::apply($query, ['title', 'culprit', 'type'], $filters['q']);
        }

        $issues = $query->limit($filters['limit'] ?? 25)->get();

        if ($issues->isEmpty()) {
            return Response::text('No matching issues.');
        }

        $projectSlugs = FaultProject::query()->whereKey($issues->pluck('fault_project_id'))->pluck('slug', 'id');

        return Response::text($issues->map(fn (FaultIssue $issue): string => sprintf(
            '#%d [%s] %s — %s (project: %s, seen %d×, last %s)',
            $issue->id,
            $issue->level,
            $issue->title,
            $issue->culprit ?: 'unknown',
            $projectSlugs[$issue->fault_project_id] ?? '?',
            $issue->times_seen,
            $issue->last_seen_at?->toIso8601String() ?? 'never',
        ))->implode("\n"));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Only issues of the project with this slug.'),
            'status' => $schema->string()->enum(['unresolved', 'resolved', 'ignored'])->description('Defaults to unresolved.'),
            'q' => $schema->string()->description('Search in title, culprit and exception type.'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Defaults to 25.'),
        ];
    }
}
