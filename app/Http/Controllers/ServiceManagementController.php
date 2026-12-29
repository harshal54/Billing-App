<?php

namespace App\Http\Controllers;

use App\Http\Controllers\api\v1\BaseApiController;
use App\Models\Cart;
use App\Models\Service;
use App\Models\ServiceCategories;
use App\Models\ServiceCategoryMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServiceManagementController extends BaseApiController
{

    public function index()
    {
        $category = ServiceCategories::whereNotNull('parent_id')->orderBy('category_name', 'asc')->pluck('category_name', 'id')->toArray();
        return view('admin.service-management.index', compact('category'));
    }

    public function datatable(Request $request)
    {

        $query = Service::with([
            'categoryMap.category.parent.parent.parent'
        ])->whereNull('deleted_at');

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('service_name', 'like', "%{$keyword}%")
                    ->orWhere('service_code', 'like', "%{$keyword}%");
            });
        }

        if ($request->status !== null && $request->status !== '') {
            $query->where('service_status', $request->status);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('categoryMap', function ($cat) use ($request) {
                $cat->where('category_id', $request->category_id);
            });
        }

        $recordsTotal = Service::count();
        $recordsFiltered = $query->count();

        $query->orderBy('id', 'DESC');

        $start  = $request->start ?? 0;
        $length = $request->length ?? 10;

        $services = $query->skip($start)->take($length)->get();

        $data = [];

        foreach ($services as $index => $service) {

            // Get category hierarchy (up to 3 levels)
            $categoryDisplay = '-';
            if ($service->categoryMap && $service->categoryMap->category) {
                $hierarchy = $this->getCategoryHierarchy($service->categoryMap->category, 3);
                $categoryDisplay = implode(' / ', array_reverse($hierarchy));
            }

            // Status badge with current status display
            $statusBadgeClass = $service->service_status ? 'bg-success' : 'bg-danger';
            $statusText = $service->service_status ? 'Active' : 'Inactive';
            $toggleTooltip = $service->service_status ? 'Active - Click to Deactivate' : 'Inactive - Click to Activate';

            $data[] = [
                'DT_RowIndex' => $start + $index + 1,
                'category' => $categoryDisplay, // Updated to show hierarchy
                'service_name' => ucfirst($service->service_name),
                'service_code' => collect(explode(',', $service->service_code))
                    ->map(fn($c) => '<span class="badge bg-secondary me-1">' . trim($c) . '</span>')
                    ->implode(''),
                'mbs_price' => number_format($service->mbs_price, 2),
                // 'ama_price' => number_format($service->ama_price, 2),
                //  Status badge + toggle switch
                'service_status' => '
                <div class="d-flex align-items-center gap-2">
                    <span class="badge ' . $statusBadgeClass . ' status-badge-' . $service->id . '">' . $statusText . '</span>
                    <label class="switch mb-0" title="' . $toggleTooltip . '" data-service-id="' . $service->id . '">
                        <input type="checkbox" ' . ($service->service_status ? 'checked' : '') . '
                            onchange="updateStatus(' . $service->id . ',\'' . route('admin.serviceManagement.toggleStatus') . '\',this)">
                        <span class="slider-table"></span>
                    </label>
                </div>',
                'action' => '
                <a href="javascript:void(0)" class="edit-category-btn"
                    data-edit-url="' . route('admin.serviceManagement.edit', $service->id) . '"
                    data-bs-toggle="modal"
                    data-bs-target="#ServiceModal" style="text-decoration:none">
                    <img src="' . asset('assets/images/edit-circle-btn.svg') . '" alt="Edit" style="width: 28px;">
                </a>
                <a href="javascript:void(0)" class="delete-service-btn"
                    data-id="' . $service->id . '"
                    data-name="' . htmlspecialchars($service->service_name) . '"
                    data-delete-url="' . route('admin.serviceManagement.destroy', $service->id) . '">
                    <img src="' . asset('assets/images/delete-circle-btn.svg') . '" alt="Delete" style="width: 28px;">
                </a>
            ',
            ];
        }

        return response()->json([
            'draw' => intval($request->draw),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    private function getCategoryHierarchy($category, $maxDepth = 3)
    {
        $hierarchy = [];
        $currentCategory = $category;
        $depth = 0;

        // Traverse up the parent chain using loaded relationships
        while ($currentCategory && $depth < $maxDepth) {
            $hierarchy[] = $currentCategory->category_name;

            // Use loaded parent relationship (no additional query)
            $currentCategory = $currentCategory->parent ?? null;

            $depth++;
        }

        return $hierarchy;
    }

    public function getTreeData()
    {
        try {
            $services = Service::with(['categoryMap.category'])
                ->whereNull('deleted_at')
                ->whereHas('categoryMap.category')
                ->orderByRaw("CASE WHEN order_number IS NULL OR order_number = '' THEN 1 ELSE 0 END")
                ->orderBy('order_number', 'asc')
                ->orderBy('service_name', 'asc')
                ->get();

            $treeData = $services->map(function ($service) {
                // Add null check and fallback
                $category = null;
                if ($service->categoryMap && $service->categoryMap->category) {
                    $category = [
                        'id' => $service->categoryMap->category->id,
                        'category_name' => $service->categoryMap->category->category_name
                    ];
                }

                return [
                    'id' => $service->id,
                    'service_name' => $service->service_name,
                    'service_code' => $service->service_code,
                    'service_status' => $service->service_status,
                    'mbs_price' => $service->mbs_price,
                    'ama_price' => $service->ama_price,
                    'category' => $category
                ];
            })  ->filter(function ($service) {
                return $service['category'] !== null; // Remove services without categories
            })->values();

            return response()->json($treeData);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to load tree data.', 'message' => $e->getMessage()], 500);
        }
    }

    public function toggleStatus(Request $request)
    {
        $service = Service::findOrFail($request->id);
        $service->service_status = !$service->service_status;
        $service->save();

        return response()->json([
            'status' => true,
            'message' => 'Status updated successfully.'
        ]);
    }

    public function add()
    {
        // Get services with their codes, remove duplicates by service_code
        $services = Service::select('id', 'service_name', 'service_code')
            ->where('deleted_at', null)
            ->orderBy('service_name', 'asc')
            ->get()
            ->unique('service_code') // Remove duplicates by service_code
            ->mapWithKeys(function ($service) {
                return [$service->id => $service->service_name . ' (' . $service->service_code . ')'];
            })
            ->toArray();

        $category = ServiceCategories::whereNotNull('parent_id')->orderBy('category_name', 'asc')->pluck('category_name', 'id')->toArray();

        return view('admin.service-management.partials.add-service-modal', compact('services', 'category'));
    }

    public function edit($id)
    {
        $service = Service::with('categoryMap')->findOrFail($id);

        // Get services with their codes, remove duplicates by service_code, exclude current service
        $services = Service::select('id', 'service_name', 'service_code')
            ->where('id', '!=', $id)
            ->where('deleted_at', null)
            ->orderBy('service_name', 'asc')
            ->get()
            ->unique('service_code') // Remove duplicates by service_code
            ->mapWithKeys(function ($srv) {
                return [$srv->id => $srv->service_name . ' (' . $srv->service_code . ')'];
            })
            ->toArray();

        $category = ServiceCategories::whereNotNull('parent_id')->orderBy('category_name', 'asc')->pluck('category_name', 'id')->toArray();

        return view('admin.service-management.partials.edit-service-modal', compact('service', 'services', 'category', 'id'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_name' => 'required|string|min:1|max:200',
            'service_code' => 'required',
            'mbs_price' => 'required|numeric|max:999999',
            'order_number' => 'nullable|integer|min:0|max:100',
            // 'ama_price' => 'required|numeric|max:999999',
            'description' => 'required|string|min:2|max:5000',
            'category_id' => 'required|exists:' . config('tables.service_categories') . ',id',
        ]);

        try {
            DB::beginTransaction();

            $existing = Service::where('service_code', strtoupper($request->service_code))
            ->whereHas('categories', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })
            ->exists();

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'This service code already exists for the selected category.'
                ], 422);
            }

            $service = new Service();
            $service->service_name = ucfirst($request->service_name);
            $service->service_code = strtoupper($request->service_code);
            $service->mbs_price = $request->mbs_price;
            $service->order_number = $request->order_number ?? 0;
            $service->ama_price = $request->ama_price;
            $service->description = $request->description;
            $service->suggestion = $request->suggestion;

            $service->excluded_items = !empty($request->excluded_items)
                ? implode(',', $request->excluded_items)
                : null;

            $service->suggested_items = !empty($request->suggested_items)
                ? implode(',', $request->suggested_items)
                : null;

            $service->service_status = 1;
            $service->save();

            ServiceCategoryMap::create([
                'category_id' => $request->category_id,
                'service_id' => $service->id,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Service created successfully!',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong while saving the service.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $service = Service::findOrFail($id);

        $request->validate([
            'service_name' => 'required|string|min:1|max:200',
            'service_code' => 'required',
            'mbs_price' => 'required|numeric|max:999999',
            'order_number' => 'nullable|integer|min:0|max:100',
            // 'ama_price' => 'required|numeric|max:999999',
            'description' => 'required|string|min:2|max:5000',
            'category_id' => 'required|exists:' . config('tables.service_categories') . ',id',
        ]);

        try {
            DB::beginTransaction();

            $service->service_name = ucfirst($request->service_name);
            $service->service_code = strtoupper($request->service_code);
            $service->mbs_price = $request->mbs_price;
            $service->ama_price = $request->ama_price;
            $service->description = $request->description;
            $service->suggestion = $request->suggestion;
            $service->order_number = $request->order_number ?? 0;

            $service->excluded_items = !empty($request->excluded_items)
                ? implode(',', $request->excluded_items)
                : null;

            $service->suggested_items = !empty($request->suggested_items)
                ? implode(',', $request->suggested_items)
                : null;

            $service->save();

            ServiceCategoryMap::where('service_id', $service->id)->delete();

            ServiceCategoryMap::create([
                'category_id' => $request->category_id,
                'service_id'  => $service->id,
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Service updated successfully!.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the service.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function check_name(Request $request, $id = null)
    {
        $service_name = $request->input('service_name');

        $exists = Service::where('service_name', $service_name)
            ->when($id, function ($query) use ($id) {
                return $query->where('id', '!=', $id);
            })
            ->exists();

        return $exists ? 'false' : 'true';
    }

    public function destroy($id)
    {
        try {
            $service = Service::findOrFail($id);

            Cart::where('service_id', $id)->delete();

            // Soft delete the service
            $service->delete();

            // Also delete the category mapping if needed
            ServiceCategoryMap::where('service_id', $id)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Service deleted successfully!'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting service: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete service. Please try again.'
            ], 500);
        }
    }
}
