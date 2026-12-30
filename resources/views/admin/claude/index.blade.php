<x-layouts.app title="Claude connector">
    <x-portal.page-header
        title="Claude connector"
        highlight="Claude"
        subtitle="Connect Claude to the admin system, so you can run the business by asking - “which franchises are short on Dolo 650?”, “create a COD order for 98300 12345”, “approve PO 42”. Claude gets the same full access as a Super Admin, and everything it does is listed below."
    />

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600">{{ session('success') }}</div>
    @endif

    <div class="mb-6 grid gap-6 lg:grid-cols-[1fr_24rem]">
        {{-- How to connect --}}
        <section class="rounded-xl border border-border bg-canvas-raised p-6" x-data="{ copied: false }">
            <h2 class="font-display text-lg font-semibold">Connect in Claude</h2>
            <ol class="mt-4 space-y-4 text-sm">
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-semibold text-primary-700">1</span>
                    <div>
                        <p>In Claude open the <a href="https://claude.ai/customize/connectors" target="_blank" rel="noopener" class="font-medium text-primary-600 underline">connectors page</a> and click <strong>+ Add &rsaquo; Add custom connector</strong>. On a Team or Enterprise plan an Owner adds it once under <strong>Organization settings &rsaquo; Connectors</strong> (Add &rsaquo; Custom &rsaquo; Web), then you click <strong>Connect</strong> on it. <a href="https://support.claude.com/en/articles/11175166-get-started-with-custom-connectors-using-remote-mcp" target="_blank" rel="noopener" class="text-xs text-ink-muted underline">Claude's guide</a></p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-semibold text-primary-700">2</span>
                    <div class="min-w-0 flex-1">
                        <p>Name it <strong>Susthayan Admin</strong> and paste this URL:</p>
                        <div class="mt-2 flex items-center gap-2">
                            <code class="min-w-0 flex-1 truncate rounded-lg border border-border bg-canvas px-3 py-2 font-code text-xs">{{ $mcpUrl }}</code>
                            <button type="button" @click="navigator.clipboard.writeText(@js($mcpUrl)); copied = true; setTimeout(() => copied = false, 1500)" class="rounded-lg border border-border px-3 py-2 text-xs font-medium hover:bg-canvas" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                        </div>
                        <p class="mt-1.5 text-xs text-ink-muted">Sign-in is detected automatically (OAuth) - leave any client ID / secret fields empty; Claude registers itself.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-semibold text-primary-700">3</span>
                    <p>Click <strong>Connect</strong>. This portal opens: sign in with your <strong>Super Admin</strong> account and press <strong>Approve</strong>. That's it - turn the connector on in a chat and ask away.</p>
                </li>
            </ol>
            <p class="mt-5 rounded-lg bg-canvas px-4 py-3 text-xs text-ink-muted">
                Claude Code: <code class="font-code">claude mcp add --transport http susthayan {{ $mcpUrl }}</code>, then <code class="font-code">/mcp</code> to sign in.
                Claude stays signed in for {{ config('mcp.refresh_token_days') }} days (renewing on its own), then asks you to approve again.
            </p>
        </section>

        {{-- Setup checks --}}
        <section class="rounded-xl border border-border bg-canvas-raised p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-semibold">Setup</h2>
                <span class="badge badge-plain {{ $ready ? 'badge-emerald' : 'badge-amber' }}">{{ $ready ? 'Ready' : 'Not ready' }}</span>
            </div>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($checks as $check)
                    <li class="flex gap-2.5">
                        @if ($check['ok'])
                            <svg viewBox="0 0 24 24" fill="none" class="mt-0.5 h-4 w-4 flex-shrink-0 text-success-600"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" class="mt-0.5 h-4 w-4 flex-shrink-0 text-honey-600"><path d="M12 8v5m0 3.5h.01M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endif
                        <div>
                            <p class="font-medium">{{ $check['label'] }}</p>
                            @unless ($check['ok'])
                                <code class="mt-0.5 block font-code text-[11px] text-ink-muted">{{ $check['fix'] }}</code>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($stats)
                <div class="mt-5 grid grid-cols-3 gap-2 border-t border-border pt-4 text-center">
                    <div><p class="font-display text-xl font-semibold">{{ $stats['today'] }}</p><p class="text-[11px] text-ink-muted">calls today</p></div>
                    <div><p class="font-display text-xl font-semibold">{{ $stats['writes_today'] }}</p><p class="text-[11px] text-ink-muted">changes today</p></div>
                    <div><p class="font-display text-xl font-semibold {{ $stats['errors_today'] ? 'text-honey-600' : '' }}">{{ $stats['errors_today'] }}</p><p class="text-[11px] text-ink-muted">refused / failed</p></div>
                </div>
            @endif
        </section>
    </div>

    {{-- Connected Claude sessions --}}
    <section class="mb-6 rounded-xl border border-border bg-canvas-raised">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
            <div>
                <h2 class="font-display font-semibold">Connections</h2>
                <p class="text-xs text-ink-muted">Each Claude app that registered with this system. Disconnecting stops it at once.</p>
            </div>
            @if ($connections->isNotEmpty())
                <form method="POST" action="{{ route('admin.claude.revoke-all') }}" onsubmit="return confirm('Disconnect every Claude connection? Each will need to be approved again.')">
                    @csrf
                    <button type="submit" class="rounded-lg border border-danger-500 px-3 py-1.5 text-xs font-medium text-danger-500 hover:bg-danger-50">Disconnect all</button>
                </form>
            @endif
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                    <th class="px-5 py-2 font-medium">App</th>
                    <th class="px-5 py-2 font-medium">Approved by</th>
                    <th class="px-5 py-2 font-medium">Last used</th>
                    <th class="px-5 py-2 text-right font-medium">Calls</th>
                    <th class="px-5 py-2 font-medium">Status</th>
                    <th class="px-5 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($connections as $connection)
                    <tr>
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ $connection->name }}</p>
                            <p class="max-w-xs truncate font-code text-[11px] text-ink-muted">{{ $connection->redirect_uris[0] ?? '' }}</p>
                        </td>
                        <td class="px-5 py-3 text-ink-muted">{{ $connection->signed_in_as ?: 'not approved yet' }}</td>
                        <td class="px-5 py-3 text-xs text-ink-muted">{{ $connection->last_used ? \Illuminate\Support\Carbon::parse($connection->last_used)->diffForHumans() : '—' }}</td>
                        <td class="px-5 py-3 text-right font-code text-xs">{{ number_format($connection->calls) }}</td>
                        <td class="px-5 py-3"><span class="badge badge-plain {{ $connection->active_tokens > 0 ? 'badge-emerald' : 'badge-sage' }}">{{ $connection->active_tokens > 0 ? 'Signed in' : 'Signed out' }}</span></td>
                        <td class="px-5 py-3 text-right">
                            <form method="POST" action="{{ route('admin.claude.revoke', $connection->id) }}" onsubmit="return confirm('Disconnect {{ addslashes($connection->name) }}?')">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-danger-500 hover:text-danger-600">Disconnect</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-ink-muted">No Claude connections yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- What Claude did --}}
    @if ($audit)
        <section class="rounded-xl border border-border bg-canvas-raised">
            <div class="px-5 py-3.5">
                <h2 class="font-display font-semibold">Everything Claude did</h2>
                <p class="text-xs text-ink-muted">One row per tool call. Data changes also appear in the system Audit Log.</p>
            </div>
            <form method="GET" class="flex flex-wrap items-end gap-3 border-t border-border px-5 py-3">
                <select name="tool" class="rounded-lg border border-border px-3 py-1.5 text-sm">
                    <option value="">All tools</option>
                    @foreach ($tools as $tool)
                        <option value="{{ $tool }}" @selected(request('tool') === $tool)>{{ $tool }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-border px-3 py-1.5 text-sm">
                    <option value="">Any result</option>
                    @foreach (['ok' => 'Done', 'error' => 'Failed', 'denied' => 'Refused'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-1.5 text-xs text-ink-muted"><input type="checkbox" name="writes" value="1" @checked(request()->boolean('writes'))> Changes only</label>
                <button class="rounded-lg bg-primary-500 px-3 py-1.5 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                            <th class="px-5 py-2 font-medium">When</th>
                            <th class="px-5 py-2 font-medium">Tool</th>
                            <th class="px-5 py-2 font-medium">Asked</th>
                            <th class="px-5 py-2 font-medium">Result</th>
                            <th class="px-5 py-2 font-medium">For</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($audit as $row)
                            <tr x-data="{ open: false }" class="align-top">
                                <td class="whitespace-nowrap px-5 py-2.5 text-xs text-ink-muted">{{ $row->created_at?->format('d M, h:i:s A') }}<span class="block font-code text-[10px]">{{ $row->duration_ms }} ms</span></td>
                                <td class="px-5 py-2.5">
                                    <span class="font-code text-xs font-medium">{{ $row->tool }}</span>
                                    @if ($row->writes) <span class="badge badge-amber badge-plain ml-1">changes</span> @endif
                                </td>
                                <td class="max-w-md px-5 py-2.5">
                                    <button type="button" @click="open = !open" class="text-left font-code text-[11px] text-ink-muted hover:text-ink">
                                        <span x-show="!open">{{ Str::limit(json_encode($row->arguments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 110) }}</span>
                                        <pre x-show="open" x-cloak class="whitespace-pre-wrap break-all">{{ json_encode($row->arguments, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </button>
                                </td>
                                <td class="max-w-sm px-5 py-2.5">
                                    <span class="badge badge-plain {{ ['ok' => 'badge-emerald', 'error' => 'badge-red', 'denied' => 'badge-red'][$row->status] ?? 'badge-sage' }}">{{ ['ok' => 'Done', 'error' => 'Failed', 'denied' => 'Refused'][$row->status] ?? $row->status }}</span>
                                    @if ($row->summary) <p class="mt-1 break-words text-xs text-ink-muted">{{ Str::limit($row->summary, 160) }}</p> @endif
                                </td>
                                <td class="px-5 py-2.5 text-xs text-ink-muted">{{ $row->user?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-ink-muted">Nothing yet - once Claude is connected, every call shows up here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3">{{ $audit->links() }}</div>
        </section>
    @endif
</x-layouts.app>
