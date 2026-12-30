<x-layouts.app title="Upload edited sheet">
    <a href="{{ route('admin.products.index') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to products
    </a>

    <x-portal.page-header
        title="Upload an edited sheet"
        highlight="edited sheet"
        subtitle="Upload a product sheet or stock sheet downloaded from Products & pricing, after editing it. Rows are matched by their ID column."
    />

    <x-form.errors />

    @if ($running)
        <div class="mb-6 max-w-3xl rounded-lg border border-honey-500/30 bg-honey-50 px-4 py-3 text-sm text-honey-700">
            Another sheet is still being applied. <a href="{{ route('admin.products.sheet.index') }}" class="font-semibold underline">See its progress</a> - you can upload once it finishes.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.products.sheet.store') }}" enctype="multipart/form-data" x-data="{ mode: @js(old('mode', 'upsert')) }" class="max-w-3xl space-y-6 rounded-xl border border-border bg-canvas-raised p-8">
        @csrf

        <div>
            <label for="file" class="mb-2 block text-sm font-medium">Sheet (CSV) *</label>
            <input type="file" name="file" id="file" accept=".csv,text/csv" required class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100">
            <p class="mt-1.5 text-xs text-ink-muted">Whether it's a product sheet or a stock sheet is worked out from its column headings. In Excel, save with File &rsaquo; Save As &rsaquo; <strong>CSV UTF-8</strong>.</p>
        </div>

        <fieldset>
            <legend class="mb-2 block text-sm font-medium">What should the upload do? *</legend>
            <div class="space-y-2">
                @foreach (\App\Models\CatalogueUpload::MODES as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm" :class="mode === @js($value) ? 'border-primary-500 bg-primary-50/50' : 'border-border'">
                        <input type="radio" name="mode" value="{{ $value }}" x-model="mode" class="mt-0.5">
                        <span>
                            <span class="font-medium">{{ $label }}</span>
                            <span class="mt-0.5 block text-xs text-ink-muted">
                                @switch($value)
                                    @case('upsert') Rows with an ID update that product or batch; rows with an empty ID are added. Rows you deleted from the sheet are left as they are. @break
                                    @case('add') Only rows with an empty ID are added. Rows that already have an ID are ignored, even if you edited them. @break
                                    @case('sync') Like the first option, plus every row that was in the downloaded sheet but isn't in this file is removed. The file must still have its "Sheet" column. @break
                                @endswitch
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div x-show="mode === 'sync'" x-cloak class="rounded-lg border border-honey-500/30 bg-honey-50 p-4 text-sm text-honey-800">
            <p class="font-medium">How removing works</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                <li><strong>Products</strong> you deleted from the sheet are taken off the storefront (you can restore them from the catalogue).</li>
                <li><strong>Stock batches</strong> you deleted are removed. If some of a batch is reserved for orders or it's in an order's history, only the unreserved quantity is cleared.</li>
            </ul>
            <label class="mt-3 flex items-start gap-2 text-xs">
                <input type="checkbox" name="purge_removed" value="1" @checked(old('purge_removed')) class="mt-0.5">
                <span>For product sheets: <strong>permanently delete</strong> removed products that have never been ordered or purchased (instead of only taking them off the storefront). This can't be undone.</span>
            </label>
        </div>

        <div class="rounded-lg border border-border bg-canvas p-4 text-xs text-ink-muted">
            <p class="mb-1 font-medium text-ink">Good to know</p>
            <ul class="list-disc space-y-0.5 pl-5">
                <li>Product names are never changed by an upload - only new rows use the Name column.</li>
                <li>Only the columns in your file are touched. Delete a column to leave that field alone.</li>
                <li>A row with a problem is skipped whole and listed afterwards with its line number - nothing else in that row is changed.</li>
                <li>Prices are the default price for every store; franchise-specific prices aren't touched.</li>
                <li>Stock sheets change the head office's own stock directly (outside a goods receipt) - every change is recorded in the audit log.</li>
            </ul>
        </div>

        <div class="flex gap-3 border-t border-border pt-6">
            <button type="submit" @disabled($running) class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600 disabled:cursor-not-allowed disabled:opacity-40">Upload and apply</button>
            <a href="{{ route('admin.products.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-ink-muted hover:bg-canvas">Cancel</a>
        </div>
    </form>
</x-layouts.app>
