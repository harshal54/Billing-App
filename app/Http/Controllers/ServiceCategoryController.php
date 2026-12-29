<?php

namespace App\Http\Controllers;

use App\Http\Controllers\api\v1\BaseApiController;
use App\Models\ServiceCategories;
use App\Models\ServiceCategoryMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServiceCategoryController extends BaseApiController
{


    public function index()
    {
        return view('admin.category-management.index');
    }

    public function datatable(Request $request)
    {
        $query = ServiceCategories::with('parent');

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('category_name', 'like', "%{$keyword}%")
                    ->orWhereHas('parent', function ($sub) use ($keyword) {
                        $sub->where('category_name', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($request->status !== null && $request->status !== '') {
            $query->where('category_status', $request->status);
        }

        $recordsTotal = ServiceCategories::count();
        $recordsFiltered = $query->count();

        $query->orderBy('id', 'DESC');

        $start  = $request->start ?? 0;
        $length = $request->length ?? 10;

        $categories = $query->skip($start)->take($length)->get();

        $data = [];
        foreach ($categories as $index => $cat) {
            // Status badge with current status display
            $statusBadgeClass = $cat->category_status ? 'bg-success' : 'bg-danger';
            $statusText = $cat->category_status ? 'Active' : 'Inactive';
            $toggleTooltip = $cat->category_status ? 'Active - Click to Deactivate' : 'Inactive - Click to Activate';

            $data[] = [
                'DT_RowIndex' => $start + $index + 1,
                'parent_name'  => $cat->parent ? ucfirst($cat->parent->category_name) : '-',
                //  Status badge + toggle switch
                'status' => '
                <div class="d-flex align-items-center gap-2">
                    <span class="badge ' . $statusBadgeClass . ' status-badge-' . $cat->id . '">' . $statusText . '</span>
                    <label class="switch mb-0" title="' . $toggleTooltip . '" data-category-id="' . $cat->id . '">
                        <input type="checkbox" ' . ($cat->category_status ? 'checked' : '') . '
                            onchange="updateStatus(' . $cat->id . ',\'' . route('admin.serviceCategory.toggleStatus') . '\',this)">
                        <span class="slider-table"></span>
                    </label>
                </div>',
                'category_name' => ucfirst($cat->category_name),
                'created_at' => $cat->created_at->format('Y-m-d'),
                'action' => '
                    <a href="javascript:void(0)" class="edit-category-btn"
                        data-edit-url="' . route('admin.serviceCategory.edit', $cat->id) . '"
                        data-bs-toggle="modal"
                        data-bs-target="#CategoryModal" style="text-decoration:none">
                        <img src="' . asset('assets/images/edit-circle-btn.svg') . '" alt="Edit" style="width: 28px;">
                    </a>
                    <a href="javascript:void(0)" class="delete-service-btn"
                        data-id="' . $cat->id . '"
                        data-name="' . htmlspecialchars($cat->category_name) . '"
                        data-delete-url="' . route('admin.serviceCategory.destroy', $cat->id) . '">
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


    public function toggleStatus(Request $request)
    {
        $category = ServiceCategories::findOrFail($request->id);
        $category->category_status = !$category->category_status;
        $category->save();

        return response()->json([
            'status' => true,
            'message' => 'Status updated successfully.'
        ]);
    }

    public function add()
    {
        // Get categories that DON'T have services (so they can be used as parent categories)
        $categories = ServiceCategories::whereDoesntHave('servicesHasManyThrough')
            ->orderBy('category_name', 'asc')
            ->get();

        return view(
            'admin.category-management.partials.add-category-modal',
            compact('categories')
        );
    }


    public function edit($id)
    {
        $category = ServiceCategories::findOrFail($id);

        // Get categories that DON'T have services, excluding the current category
        $categories = ServiceCategories::where('id', '!=', $id)
            ->whereDoesntHave('servicesHasManyThrough')
            ->orderBy('category_name', 'asc')
            ->get();

        return view('admin.category-management.partials.edit-category-modal', compact('category', 'categories', 'id'));
    }

    public function update(Request $request, $id)
    {
        $category = ServiceCategories::findOrFail($id);

        // Check if trying to set itself as parent
        if ($request->parent_id && $request->parent_id == $id) {
            return response()->json([
                'status' => false,
                'message' => 'A category cannot be its own parent!'
            ], 422);
        }

        // Check if trying to set a child category as parent (circular reference)
        if ($request->parent_id) {
            $parent = ServiceCategories::find($request->parent_id);
            if ($parent && $parent->parent_id == $id) {
                return response()->json([
                    'status' => false,
                    'message' => 'Cannot set a subcategory as parent of its own parent!.'
                ], 422);
            }
        }

        // Check for duplicate name in same parent level
        $duplicate = ServiceCategories::where('category_name', $request->category_name)
            ->where('id', '!=', $id)
            ->where(function ($q) use ($request) {
                if ($request->parent_id) {
                    $q->where('parent_id', $request->parent_id);
                } else {
                    $q->whereNull('parent_id');
                }
            })
            ->exists();

        if ($duplicate) {
            return response()->json([
                'status' => false,
                'message' => 'A category with this name already exists at this level!.'
            ], 422);
        }

        // Validation Rules
        $rules = [
            'category_name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:' . config('tables.service_categories') . ',id',
            'order_number' => 'nullable|integer|min:0|max:100',
        ];

        if (!$request->parent_id && !$category->icon && !$request->hasFile('icon')) {
            $rules['icon'] = [
                'nullable',
                'file',
                'max:2048',
                function ($attribute, $file, $fail) {
                    $ext = strtolower($file->getClientOriginalExtension());

                    // Allow png, jpg, jpeg, svg
                    $allowed = ['png', 'jpg', 'jpeg', 'svg'];

                    if (!in_array($ext, $allowed)) {
                        return $fail("The $attribute must be PNG, JPG, JPEG or SVG.");
                    }
                }
            ];
        }

        $validated = $request->validate($rules);

        // Handle icon upload
        if ($request->hasFile('icon')) {
            // Delete old icon if exists
            if ($category->icon && file_exists(public_path($category->icon))) {
                unlink(public_path($category->icon));
            }

            // Upload new icon to public/icons folder
            $file = $request->file('icon');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('iconss'), $filename);
            $category->icon = 'iconss/' . $filename;
        } else if (!$category->icon) {
            $category->icon = 'assets/images/logo.png';
        }


        // Update category
        $category->category_name = $request->category_name;
        $category->parent_id = $request->parent_id ?? null;
        $category->order_number = $request->order_number ?? 0;
        $category->save();

        return response()->json([
            'status' => true,
            'message' => 'Category updated successfully!.'
        ]);
    }

    public function store(Request $request)
    {

        // Check if trying to create duplicate name in same parent level
        $duplicate = ServiceCategories::where('category_name', $request->category_name)
            ->where(function ($q) use ($request) {
                if ($request->parent_id) {
                    $q->where('parent_id', $request->parent_id);
                } else {
                    $q->whereNull('parent_id');
                }
            })
            ->exists();

        if ($duplicate) {
            return response()->json([
                'status' => false,
                'message' => 'A category with this name already exists at this level!.'
            ], 422);
        }

        // Validation Rules
        $rules = [
            'category_name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:' . config('tables.service_categories') . ',id',
            'order_number' => 'nullable|integer|min:0|max:100',
            'icon' => [
                'nullable',
                'file',
                'mimes:png,jpg,jpeg,svg',
                'max:2048',
                function ($attribute, $file, $fail) {
                    $ext = strtolower($file->getClientOriginalExtension());

                    // Allow png, jpg, jpeg, svg
                    $allowed = ['png', 'jpg', 'jpeg', 'svg'];

                    if (!in_array($ext, $allowed)) {
                        return $fail("The $attribute must be PNG, JPG, JPEG or SVG.");
                    }
                }
            ],
        ];



        $validated = $request->validate($rules);

        // Handle icon upload
        $iconPath = null;
        if ($request->hasFile('icon')) {
            $file = $request->file('icon');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('iconss'), $filename);
            $iconPath = 'iconss/' . $filename;
        } else {
            $iconPath = 'assets/images/logo.png';
        }

        // Create category
        $service_cat = new ServiceCategories();
        $service_cat->category_name = ucfirst($request->category_name);
        $service_cat->parent_id = $request->parent_id ?? null;
        $service_cat->icon = $iconPath;
        $service_cat->order_number = $request->order_number ?? 0;
        $service_cat->category_status = 1;
        $service_cat->save();

        return response()->json([
            'status' => true,
            'message' => 'Category created successfully!.'
        ]);
    }

    public function check_name(Request $request, $id = null)
    {
        $category_name = $request->input('category_name');

        $exists = ServiceCategories::where('category_name', $category_name)
            ->when($id, function ($query) use ($id) {
                return $query->where('id', '!=', $id);
            })
            ->exists();

        return $exists ? 'false' : 'true';
    }


    public function getTreeData()
    {
        try {
            //  Use the correct relationship name
           $categories = ServiceCategories::withCount('servicesHasManyThrough')
                ->orderBy('parent_id', 'asc') // group children under same parent
                ->orderByRaw("CASE WHEN order_number IS NULL OR order_number = '' THEN 1 ELSE 0 END")
                ->orderBy('order_number', 'asc')
                ->orderBy('category_name', 'asc')
                ->get();

            $treeData = $categories->map(function ($category) {
                return [
                    'id' => $category->id,
                    'category_name' => $category->category_name,
                    'category_status' => $category->category_status,
                    'parent_id' => $category->parent_id,
                    'icon' => $category->icon,
                    'has_services' => $category->services_has_many_through_count > 0
                ];
            });

            return response()->json($treeData);
        } catch (\Exception $e) {
            Log::error('getTreeData error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $category = ServiceCategories::findOrFail($id);

            // Check if category has child categories
            $hasChildren = ServiceCategories::where('parent_id', $id)->exists();

            if ($hasChildren) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete this category because it has subcategories. Please delete all subcategories first.'
                ], 422);
            }

            // Get all services in this category
            $services = $category->servicesHasManyThrough()->get();

            if ($services->count() > 0) {
                foreach ($services as $service) {
                    //  Delete service category mapping first
                    ServiceCategoryMap::where('service_id', $service->id)->delete();

                    //  This will trigger the booted() method in Service model
                    // which will delete carts and favourites automatically
                    $service->delete();
                }
            }

            // Delete icon file if exists (except default logo)
            if (
                $category->icon &&
                $category->icon !== 'assets/images/logo.png' &&
                file_exists(public_path($category->icon))
            ) {
                unlink(public_path($category->icon));
            }

            // Delete the category (soft delete)
            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'Category and all associated services deleted successfully!'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting category: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete category. Please try again.'
            ], 500);
        }
    }
}
