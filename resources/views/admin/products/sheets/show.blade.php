<x-layouts.app title="Sheet upload #{{ $upload->id }}">
    <a href="{{ route('admin.products.sheet.index') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        All sheet uploads
    </a>

    <x-portal.page-header
        :title="($upload->type === 'stock' ? 'Stock' : 'Product').' sheet upload'"
        highlight="sheet upload"
        :subtitle="$upload->original_filename.' · '.\App\Models\CatalogueUpload::MODES[$upload->mode].' · uploaded by '.($upload->uploader?->name ?? 'someone').' '.$upload->created_at->diffForHumans()"
    />

    <div x-data="uploadProgress(@js($upload->toStatusArray()), @js(route('admin.products.sheet.status', $upload)))" class="space-y-6">
        <div class="rounded-xl border border-border bg-canvas-raised p-5">
            <div class="mb-2 flex items-center justify-between text-sm">
                <p class="font-medium">
                    <span x-show="s.status === 'pending'">Waiting to start&hellip;</span>
                    <span x-show="s.status === 'processing'">Applying&hellip; <span class="font-code text-ink-muted" x-text="s.processed_rows.toLocaleString('en-IN') + ' / ' + s.total_rows.toLocaleString('en-IN') + ' rows'"></span></span>
                    <span x-show="s.status === 'completed'" class="text-success-600">Done</span>
                    <span x-show="s.status === 'failed'" class="text-danger-600">Stopped</span>
                </p>
                <p class="font-code text-xs text-ink-muted" x-text="s.progress + '%'"></p>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-canvas">
                <div class="h-full rounded-full transition-all duration-500" :class="s.status === 'failed' ? 'bg-danger-500' : 'bg-primary-500'" :style="'width: ' + s.progress + '%'"></div>
            </div>
            <p x-show="s.error_message" x-text="s.error_message" class="mt-3 rounded-lg border border-danger-500/30 bg-danger-50 px-3 py-2 text-sm text-danger-600"></p>
            @if ($upload->sheet)
                <p class="mt-3 text-xs text-ink-muted">From downloaded sheet <span class="font-code">{{ $upload->sheet->ref }}</span> ({{ number_format($upload->sheet->row_count) }} rows, {{ $upload->sheet->created_at->format('d M Y, h:i A') }}).</p>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @foreach (['created' => ['Added', 'new rows'], 'updated' => ['Updated', 'changed'], 'unchanged' => ['Unchanged', 'left as they were'], 'removed' => ['Removed', 'taken out'], 'skipped' => ['Skipped', 'with problems']] as $key => [$label, $hint])
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <p class="text-sm font-medium text-ink-muted">{{ $label }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight {{ $key === 'skipped' ? 'text-honey-600' : '' }}" x-text="s.{{ $key }}.toLocaleString('en-IN')">{{ number_format($upload->{$key.'_count'}) }}</p>
                    <p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        <template x-if="s.finished">
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.products.index') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Back to the catalogue</a>
                <a x-show="s.skipped > 0" href="{{ route('admin.products.sheet.show', $upload) }}" class="rounded-lg border border-border px-4 py-2 text-sm font-medium hover:bg-canvas">Refresh to see skipped rows</a>
            </div>
        </template>

        @if (! empty($upload->row_errors))
            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="px-5 py-3.5">
                    <h2 class="font-display font-semibold">Skipped rows</h2>
                    <p class="text-xs text-ink-muted">Fix these in your file and upload it again (with "Update existing rows and add new ones") - rows that already went in are simply left unchanged the second time.@if ($upload->skipped_count > count($upload->row_errors)) Showing the first {{ count($upload->row_errors) }} of {{ number_format($upload->skipped_count) }}.@endif</p>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                            <th class="px-5 py-2 font-medium">Line</th>
                            <th class="px-5 py-2 font-medium">ID</th>
                            <th class="px-5 py-2 font-medium">Problem</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($upload->row_errors as $error)
                            <tr>
                                <td class="px-5 py-2 font-code text-xs">{{ $error['line'] }}</td>
                                <td class="px-5 py-2 font-code text-xs">{{ $error['id'] ?: 'new' }}</td>
                                <td class="px-5 py-2">{{ $error['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
        function uploadProgress(initial, url) {
            return {
                s: initial,
                init() { if (!this.s.finished) this.poll(); },
                async poll() {
                    try {
                        const res = await fetch(url, { headers: { Accept: 'application/json' } });
                        this.s = await res.json();
                    } catch (e) {}
                    if (!this.s.finished) setTimeout(() => this.poll(), 1500);
                    else if (this.s.skipped > 0 && !@js(! empty($upload->row_errors))) window.location.reload();
                },
            };
        }
    </script>
</x-layouts.app>
