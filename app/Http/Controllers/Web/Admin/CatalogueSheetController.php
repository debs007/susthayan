<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessCatalogueUploadJob;
use App\Models\CatalogueSheet;
use App\Models\CatalogueUpload;
use App\Models\Product;
use App\Services\Catalog\CatalogueSheetService;
use App\Support\CatalogueFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download selected products as a CSV, edit it (Excel / Google Sheets),
 * upload it back. See CatalogueSheetService for the columns and
 * CatalogueSheetImporter for what an upload does.
 */
class CatalogueSheetController extends Controller
{
    /**
     * Either the ticked products (ids[]) or every product matching the
     * list's filters (all=1).
     */
    public function export(Request $request, CatalogueSheetService $sheets): StreamedResponse|RedirectResponse
    {
        $data = $request->validate([
            'sheet' => ['required', Rule::in([CatalogueSheet::TYPE_PRODUCTS, CatalogueSheet::TYPE_STOCK])],
            'all' => ['nullable', 'boolean'],
            'ids' => ['required_unless:all,1', 'array', 'max:5000'],
            'ids.*' => ['integer'],
        ], [
            'ids.required_unless' => 'Tick at least one product, or choose all matching products.',
            'ids.max' => 'Tick up to 5,000 products, or use "Select all matching" for more.',
        ]);

        $filters = $request->only(CatalogueFilters::KEYS);

        if ($request->boolean('all')) {
            $query = CatalogueFilters::apply(Product::query(), $filters);
            $description = 'All products: '.CatalogueFilters::describe($filters);
        } else {
            $ids = array_map('intval', $data['ids']);
            $query = Product::query()->whereIn('id', $ids);
            $description = count($ids).' selected '.str('product')->plural(count($ids));
            $filters = ['ids_count' => count($ids)];
        }

        $filters['description'] = $description;

        if (! (clone $query)->exists()) {
            return back()->withErrors(['sheet' => 'No products match - nothing to download.']);
        }

        return $data['sheet'] === CatalogueSheet::TYPE_STOCK
            ? $sheets->exportStock($query, $request->user(), $filters)
            : $sheets->exportProducts($query, $request->user(), $filters);
    }

    public function index(): View
    {
        return view('admin.products.sheets.index', [
            'uploads' => CatalogueUpload::with(['uploader:id,name', 'sheet:id,ref'])->latest()->paginate(20, ['*'], 'uploads_page'),
            'sheets' => CatalogueSheet::with('creator:id,name')->latest()->limit(15)->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.products.sheets.create', [
            'type' => $request->query('type') === CatalogueSheet::TYPE_STOCK ? CatalogueSheet::TYPE_STOCK : CatalogueSheet::TYPE_PRODUCTS,
            'running' => CatalogueUpload::whereIn('status', ['pending', 'processing'])->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:200000'],
            'mode' => ['required', Rule::in(array_keys(CatalogueUpload::MODES))],
            'purge_removed' => ['nullable', 'boolean'],
        ], [
            'file.mimes' => 'Upload a CSV file. In Excel use File > Save As > "CSV UTF-8".',
        ]);

        // One at a time - two uploads editing the same rows would race.
        if (CatalogueUpload::whereIn('status', ['pending', 'processing'])->where('created_at', '>', now()->subHours(6))->exists()) {
            return back()->withErrors(['file' => 'Another sheet is still being applied - wait for it to finish first.'])->withInput();
        }

        $file = $request->file('file');

        // Read the heading row now, so a wrong file is turned away here
        // rather than failing in the background.
        $handle = fopen($file->getRealPath(), 'r');
        $header = $handle ? fgetcsv($handle, escape: '') : false;
        $handle && fclose($handle);
        [$type] = $header ? CatalogueSheetService::mapHeader($header) : [null];

        if ($type === null) {
            return back()->withErrors(['file' => 'This file isn\'t a downloaded product or stock sheet - its first row must be the sheet\'s column headings (ID, Name, ... or Stock ID, Product ID, Batch no, ...).'])->withInput();
        }

        $upload = CatalogueUpload::create([
            'type' => $type,
            'mode' => $request->string('mode'),
            'purge_removed' => $type === CatalogueSheet::TYPE_PRODUCTS && $request->boolean('purge_removed'),
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $file->store('catalogue-uploads', 'local'),
            'status' => 'pending',
            'uploaded_by' => $request->user()->id,
        ]);

        ProcessCatalogueUploadJob::dispatch($upload);

        return redirect()->route('admin.products.sheet.show', $upload);
    }

    public function show(CatalogueUpload $upload): View
    {
        return view('admin.products.sheets.show', [
            'upload' => $upload->load(['uploader:id,name', 'sheet']),
        ]);
    }

    public function status(CatalogueUpload $upload): JsonResponse
    {
        return response()->json($upload->toStatusArray());
    }
}
