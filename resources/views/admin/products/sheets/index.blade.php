<x-layouts.app title="Sheet uploads">
    <a href="{{ route('admin.products.index') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to products
    </a>

    <x-portal.page-header
        title="Catalogue sheets"
        highlight="sheets"
        subtitle="Sheets downloaded from Products & pricing, and the edited sheets uploaded back."
    >
        @if (auth()->user()->hasRole('Super Admin'))
            <x-slot:actions>
                <a href="{{ route('admin.products.sheet.create') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Upload edited sheet</a>
            </x-slot:actions>
        @endif
    </x-portal.page-header>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="rounded-xl border border-border bg-canvas-raised">
            <div class="px-5 py-3.5"><h2 class="font-display font-semibold">Uploads</h2></div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                        <th class="px-5 py-2 font-medium">File</th>
                        <th class="px-5 py-2 font-medium">Mode</th>
                        <th class="px-5 py-2 text-right font-medium">Added / updated / removed</th>
                        <th class="px-5 py-2 font-medium">Status</th>
                        <th class="px-5 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($uploads as $upload)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $upload->original_filename }}</p>
                                <p class="text-xs text-ink-muted">{{ $upload->type === 'stock' ? 'Stock' : 'Product' }} sheet{{ $upload->sheet ? ' '.$upload->sheet->ref : '' }} &middot; {{ $upload->uploader?->name }} &middot; {{ $upload->created_at->format('d M Y, h:i A') }}</p>
                            </td>
                            <td class="px-5 py-3 text-xs text-ink-muted">{{ ['upsert' => 'Update + add', 'add' => 'Add only', 'sync' => 'Update, add + remove'][$upload->mode] ?? $upload->mode }}</td>
                            <td class="px-5 py-3 text-right font-code text-xs">
                                {{ number_format($upload->created_count) }} / {{ number_format($upload->updated_count) }} / {{ number_format($upload->removed_count) }}
                                @if ($upload->skipped_count) <span class="block text-honey-600">{{ number_format($upload->skipped_count) }} skipped</span> @endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="badge badge-plain {{ ['completed' => 'badge-emerald', 'failed' => 'badge-red', 'processing' => 'badge-amber', 'pending' => 'badge-sage'][$upload->status] ?? 'badge-sage' }}">{{ ucfirst($upload->status) }}</span>
                            </td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('admin.products.sheet.show', $upload) }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Details →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-ink-muted">No sheets uploaded yet. Tick products in the catalogue, download a sheet, edit it, and upload it here.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-5 py-3">{{ $uploads->links() }}</div>
        </div>

        <div class="rounded-xl border border-border bg-canvas-raised">
            <div class="px-5 py-3.5"><h2 class="font-display font-semibold">Recent downloads</h2></div>
            <ul class="divide-y divide-border text-sm">
                @forelse ($sheets as $sheet)
                    <li class="px-5 py-3">
                        <p class="font-code text-xs font-semibold">{{ $sheet->ref }}</p>
                        <p>{{ $sheet->label() }} &middot; {{ number_format($sheet->row_count) }} rows</p>
                        <p class="text-xs text-ink-muted">{{ $sheet->filters['description'] ?? '' }}</p>
                        <p class="text-xs text-ink-muted">{{ $sheet->creator?->name }} &middot; {{ $sheet->created_at->format('d M Y, h:i A') }}</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-ink-muted">Nothing downloaded yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-layouts.app>
