<div x-data="{ quickOpen: {{ $issue->ai_deep_analysis ? 'false' : 'true' }} }">
    <x-card>
        <div class="flex items-start justify-between gap-3 mb-8">
            <div>
                <h2 class="flex items-center gap-1.5 text-sm font-medium text-gray-700">
                    <x-lucide-sparkles class="h-4 w-4 text-indigo-500" />
                    AI analysis
                </h2>
            </div>

            <x-dropdown align="right" class="p-3" x-data="{ tab: 'prompt' }">
                <x-slot:trigger>
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                        <x-lucide-wand-sparkles class="h-3.5 w-3.5 text-indigo-500" />
                        Fix with AI
                    </button>
                </x-slot:trigger>

                <div class="w-[26rem] max-w-full">
                <div class="mb-3 flex gap-1 rounded-lg bg-gray-100 p-0.5 text-xs font-medium" role="tablist">
                    <button type="button" role="tab" @click="tab = 'prompt'" :aria-selected="tab === 'prompt'" :class="tab === 'prompt' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500'" class="flex-1 rounded-md px-2 py-1">Prompt</button>
                    <button type="button" role="tab" @click="tab = 'mcp'" :aria-selected="tab === 'mcp'" :class="tab === 'mcp' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500'" class="flex-1 rounded-md px-2 py-1">MCP server</button>
                </div>

                <div x-show="tab === 'prompt'" role="tabpanel">
                    <p class="mb-2 text-xs text-gray-500">Paste this into your coding agent, in your project:</p>
                    <x-credential :value="'Fix the error caught by zerrors with id '.$issue->id" />
                </div>

                <div x-show="tab === 'mcp'" x-cloak role="tabpanel" class="space-y-3">
                    <p class="text-xs text-gray-500">Add the zerrors MCP server once, for all your projects (you'll sign in to zerrors on first use):</p>
                    @php($mcpUrl = route('mcp'))
                    @foreach([
                        'Claude Code' => "claude mcp add --transport http --scope user zerrors {$mcpUrl}",
                        'Codex' => "codex mcp add zerrors --url {$mcpUrl}",
                        'Gemini CLI' => "gemini mcp add --transport http --scope user zerrors {$mcpUrl}",
                        'VS Code' => 'code --add-mcp '.json_encode(['name' => 'zerrors', 'type' => 'http', 'url' => $mcpUrl], JSON_UNESCAPED_SLASHES),
                        'Cursor & others (~/.cursor/mcp.json)' => json_encode(['mcpServers' => ['zerrors' => ['url' => $mcpUrl]]], JSON_UNESCAPED_SLASHES),
                    ] as $client => $command)
                        <div>
                            <p class="mb-1 text-xs font-medium text-gray-700">{{ $client }}</p>
                            <x-credential :value="$command" />
                        </div>
                    @endforeach
                </div>
                </div>
            </x-dropdown>
        </div>

        @if($error)
            <p class="mt-3 text-sm text-red-600">{{ $error }}</p>
        @endif

        <div wire:loading wire:target="analyze" class="mt-3">
            <div wire:stream="analysis-stream" class="prose prose-sm max-h-[32rem] max-w-none overflow-y-auto text-sm whitespace-pre-wrap break-words text-gray-700"></div>
        </div>

        <div wire:loading.remove wire:target="analyze">
            @if($issue->ai_analysis)
                <div class="mt-3">
                    <button type="button" @click="quickOpen = ! quickOpen" class="flex w-full items-center justify-between gap-1.5 text-left">
                        <h3 class="flex items-center gap-1.5 text-sm font-medium text-gray-700">
                            <x-lucide-file-text class="h-4 w-4 text-indigo-500" />
                            Analysis
                        </h3>
                        <x-lucide-chevron-down class="h-4 w-4 shrink-0 text-gray-400 transition-transform" x-bind:class="{ '-rotate-180': quickOpen }" />
                    </button>
                    @if($issue->ai_analyzed_at)
                        <p class="text-xs text-gray-400">Last analyzed {{ $issue->ai_analyzed_at->diffForHumans() }}</p>
                    @endif

                    <div x-show="quickOpen" x-collapse class="prose prose-sm mt-3 max-h-[42rem] max-w-none overflow-y-auto prose-headings:text-sm prose-headings:font-medium prose-headings:text-gray-700">
                        {!! \Illuminate\Support\Str::markdown($issue->ai_analysis) !!}
                    </div>
                </div>

                <div wire:loading wire:target="deepen" class="mt-4 border-t border-gray-100 pt-4">
                    <h3 class="flex items-center gap-1.5 text-sm font-medium text-gray-700">
                        <x-lucide-telescope class="h-4 w-4 text-indigo-500" />
                        Deeper explanation
                    </h3>
                    <div wire:stream="deepen-stream" class="prose prose-sm mt-3 max-h-[32rem] max-w-none overflow-y-auto text-sm whitespace-pre-wrap break-words text-gray-700"></div>
                </div>

                <div wire:loading.remove wire:target="deepen">
                    @if($issue->ai_deep_analysis)
                        <div class="mt-4 border-t border-gray-100 pt-4" x-data="{ open: true }">
                            <button type="button" @click="open = ! open" class="flex w-full items-center justify-between gap-1.5 text-left">
                                <h3 class="flex items-center gap-1.5 text-sm font-medium text-gray-700">
                                    <x-lucide-telescope class="h-4 w-4 text-indigo-500" />
                                    Deeper explanation
                                </h3>
                                <x-lucide-chevron-down class="h-4 w-4 shrink-0 text-gray-400 transition-transform" x-bind:class="{ '-rotate-180': open }" />
                            </button>
                            @if($issue->ai_deep_analyzed_at)
                                <p class="text-xs text-gray-400">Last generated {{ $issue->ai_deep_analyzed_at->diffForHumans() }}</p>
                            @endif
                            <div x-show="open" x-collapse class="prose prose-sm mt-3 max-h-[42rem] max-w-none overflow-y-auto prose-headings:text-sm prose-headings:font-medium prose-headings:text-gray-700">
                                {!! \Illuminate\Support\Str::markdown($issue->ai_deep_analysis) !!}
                            </div>
                        </div>
                    @endif
                </div>
            @elseif(! $organization->hasAiConfigured())
                <p class="mt-2 text-sm text-gray-500">
                    No AI provider connected yet.
                    <a href="{{ route('organizations.settings.edit', $organization) }}" class="font-medium text-gray-900 hover:underline">Connect one in settings</a>
                    to get a suggested cause and fix for issues.
                </p>
            @else
                <p class="mt-2 text-sm text-gray-500">Not analyzed yet.</p>
            @endif
        </div>

        @if($organization->hasAiConfigured() && auth()->user()?->can('write', $organization))
            <div class="mt-4 flex items-stretch gap-2">
                <button
                    type="button"
                    wire:click="analyze"
                    wire:loading.attr="disabled"
                    wire:target="analyze,deepen"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 disabled:opacity-50"
                >
                    <span wire:loading wire:target="analyze">
                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                    </span>
                    <span wire:loading.remove wire:target="analyze" class="inline-flex items-center gap-1.5">
                        <x-lucide-sparkles class="h-4 w-4" />
                        {{ $issue->ai_analysis ? 'Re-analyze' : 'Analyze with AI' }}
                    </span>
                    <span wire:loading wire:target="analyze">Analyzing&hellip;</span>
                </button>

                @if($issue->ai_analysis)
                    <button
                        type="button"
                        wire:click="deepen"
                        @click="quickOpen = false"
                        wire:loading.attr="disabled"
                        wire:target="analyze,deepen"
                        title="Ask the AI to think longer and explain in more detail"
                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 disabled:opacity-50"
                    >
                        <span wire:loading wire:target="deepen">
                            <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                        </span>
                        <span wire:loading.remove wire:target="deepen" class="inline-flex items-center gap-1.5">
                            <x-lucide-telescope class="h-4 w-4" />
                            {{ $issue->ai_deep_analysis ? 'Re-explain in detail' : 'Explain in more detail' }}
                        </span>
                        <span wire:loading wire:target="deepen">Thinking&hellip;</span>
                    </button>
                @endif
            </div>
        @endif
    </x-card>
</div>
