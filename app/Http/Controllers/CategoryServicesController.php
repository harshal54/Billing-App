<?php

namespace App\Http\Controllers;

use App\Http\Controllers\api\v1\BaseApiController;
use App\Models\Cart;
use App\Models\Favourite;
use App\Models\PatientDetails;
use App\Models\Service;
use App\Models\ServiceCategories;
use App\Traits\SearchHelper;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CategoryServicesController extends BaseApiController
{
    use SearchHelper;
    /**
     * Get all service categories with subcategories
     *
     * @return \Illuminate\Http\JsonResponse
     */

    private function getCategoryHierarchy($categoryId)
    {
        $hierarchy = [];
        $category = ServiceCategories::find($categoryId);

        while ($category) {
            array_unshift($hierarchy, [
                'id' => $category->id,
                'name' => $category->category_name,
            ]);

            if ($category->parent_id) {
                $category = ServiceCategories::find($category->parent_id);
            } else {
                $category = null;
            }
        }

        return $hierarchy;
    }

    // Modified searchServices helper method
    private function searchServices($search, $userId, $patientId = null)
    {
        $query = Service::where('service_status', 1)
            ->where(function ($q) use ($search) {
                $q->where('service_name', 'like', "%{$search}%")
                    ->orWhere('service_code', 'like', "%{$search}%");
            })
            ->with('categoryMap.category')
            ->orderBy('service_name', 'asc');

        // Eager load favourites and cart to avoid N+1 queries
        if ($userId) {
            $query->with(['favourites' => function ($q) use ($userId) {
                $q->where('user_id', $userId);
            }]);
        }

        if ($patientId) {
            $query->with(['carts' => function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            }]);
        }

        $services = $query->get();

        return $services->map(function ($service) use ($userId, $patientId) {
            $category = $service->categoryMap && $service->categoryMap->category
                ? $service->categoryMap->category
                : null;

            $categoryId = $category ? $category->id : null;
            $categoryName = $category ? $category->category_name : null;
            $hierarchy = $categoryId ? $this->getCategoryHierarchy($categoryId) : [];

            //  Use eager loaded relationship
            $isFavourite = $patientId ? $service->favourites->isNotEmpty() : false;

            //  Use eager loaded relationship
            $quantity = 0;
            if ($patientId && $service->carts->isNotEmpty()) {
                $quantity = $service->carts->first()->quantity;
            }

            return [
                'type' => 'service',
                'id' => $service->id,
                'name' => $service->service_name,
                'service_code' => $service->service_code,
                'mbs_description' => $service->description,
                'mbs_price' => $service->mbs_price,
                'ama_price' => $service->ama_price,
                'excluded_items' => $service->excluded_items,
                'suggested_items' => $service->suggested_items,
                'is_favourite' => $isFavourite,
                'quantity' => $quantity,
                'category_id' => $categoryId,
                'category_name' => $categoryName,
                'hierarchy' => $hierarchy,
            ];
        });
    }


    public function showCategoryServices(Request $request)
    {
        try {
            // Validate inputs
            $request->validate([
                'patient_id' => 'nullable|integer|exists:' . config('tables.patient_details') . ',id',
                'category_id' => 'nullable|integer|exists:' . config('tables.service_categories') . ',id',
                'search' => 'nullable|string',
            ]);

            $userId = Auth::id();
            $patientId = $request->patient_id;
            $search = strtolower(trim($request->search));
            $categoryId = $request->category_id;

            $patient = null;
            if ($patientId) {
                $patient = PatientDetails::where('id', $patientId)
                    ->where('user_id', $userId)
                    ->first();

                if (!$patient) {
                    return $this->sendError('Invalid patient ID or unauthorized access.', [], 401);
                }
            }

            $categories = collect();
            $services = collect();

            // Handle unified search (categories + services)
            if (!empty($search)) {
                // Search categories using helper
                $categories = $this->searchCategories($search);

                // Search services using helper
                $services = $this->searchServices($search, $userId, $patientId);


                // Merge categories and services
                $categoryArray = $categories->toArray();
                $serviceArray = $services->toArray();
                $results = collect(array_merge($categoryArray, $serviceArray));

                $response = [
                    'search_query' => $request->search,
                    'total_results' => $categories->count() + $services->count(),
                    'categories_count' => $categories->count(),
                    'services_count' => $services->count(),
                    'results' => $results->values()
                ];
            }
            // Handle specific category_id
            elseif ($categoryId) {
                $category = ServiceCategories::where('category_status', 1)
                    ->with('childrenRecursive')
                    ->find($categoryId);

                if ($category) {
                    $categories->push($this->mapCategoryWithChildren($category));
                }

                $response = [
                    'categories' => $categories->values()
                ];
            }
            // Default: Load all root categories
            else {
                $rootCategories = ServiceCategories::with('childrenRecursive')
                    ->whereNull('parent_id')
                    ->where('category_status', 1)
                    ->orderBy('category_name', 'asc')
                    ->get();

                foreach ($rootCategories as $cat) {
                    $categories->push($this->mapCategoryWithChildren($cat));
                }

                $response = [
                    'categories' => $categories->values()
                ];
            }

            // Include patient data if patient_id was provided
            if ($patient) {
                $response['patient'] = [
                    'id' => $patient->id,
                    'name' => $patient->patient_name ?? null,
                    'dob' => $patient->dob,
                    'gender' => $patient->gender ?? null,
                    'hospital_ur_number' => $patient->hospital_ur_number ?? null,
                    'medicare_number' => $patient->medicare_number ?? null,
                    'health_fund' => $patient->health_fund ?? null,
                    'health_fund_membership_number' => $patient->health_fund_membership_number ?? null,
                ];
            }

            return $this->sendResponse($response, 'Service categories fetched successfully.');
        } catch (\Exception $e) {
            return $this->sendError('An error occurred.', $e->getMessage());
        }
    }

    private function mapCategoryWithChildren($category, $search = null)
    {
        $mapped = [
            'type' => 'category',
            'id' => $category->id,
            'category_name' => $category->category_name,
            'icon' => $category->icon ? asset($category->icon) : asset('assets/images/logo.svg'),
            'status' => $category->category_status,
            'parent_id' => $category->parent_id,
        ];

        // Add parent info if exists
        if ($category->parent) {
            $mapped['parent_name'] = $category->parent->category_name;
        }

        // Check if has subcategories
        if ($category->childrenRecursive && $category->childrenRecursive->isNotEmpty()) {
            $mapped['has_subcategories'] = true;
            $mapped['subcategory_count'] = $category->childrenRecursive->count();

            //  Sort subcategories alphabetically by category_name
            $sortedChildren = $category->childrenRecursive->sortBy('category_name')->values();

            $mapped['subcategories'] = $sortedChildren->map(function ($child) use ($search) {
                return $this->mapCategoryWithChildren($child, $search);
            })->values()->all();
        } else {
            $mapped['has_subcategories'] = false;
            $mapped['subcategory_count'] = 0;
        }

        return $mapped;
    }

    public function getServices(Request $request)
    {
        try {
            $validated = Validator::make($request->all(), [
                'category_id' => 'nullable|integer|exists:mbs_service_categories,id',
                'service_id'  => 'nullable|integer|exists:' . config('tables.services') . ',id',
                'patient_id'  => 'nullable|integer|exists:' . config('tables.patient_details') . ',id',
                'is_favourite'  => 'nullable|boolean',
                'search'      => 'nullable|string',
                'page'        => 'nullable|integer|min:1',
                'per_page'    => 'nullable|integer|min:1',
            ]);

            if ($validated->fails()) {
                $firstError = collect($validated->errors()->all())->first();
                return $this->sendError($firstError, [], 422);
            }

            $categoryId = $request->category_id;
            $serviceId  = $request->service_id;
            $patientId  = $request->patient_id;
            $userId     = Auth::id();
            $search     = $request->search;
            $isFavourite   = $request->is_favourite;
            $perPage    = $request->per_page ?? 10;

            // Check patient ownership only if patient_id is provided
            $patient = null;
            if ($patientId) {
                $patient = PatientDetails::where('id', $patientId)
                    ->where('user_id', $userId)
                    ->first();

                if (!$patient) {
                    return $this->sendError('Invalid patient ID or unauthorized access.');
                }
            }

            // Load category if provided
            $category = null;
            if ($categoryId) {
                $category = ServiceCategories::find($categoryId);

                if (!$category) {
                    return $this->sendError('Category not found.', [], 404);
                }

                if ($category->category_status != 1) {
                    return $this->sendError('Category is not active.', [], 400);
                }
            }

            // Query builder
            $serviceQuery = Service::query();

            // NEW - Apply service_id filter if provided (highest priority)
            if ($serviceId) {
                $serviceQuery->where('id', $serviceId);
            }

            // Apply category filter only if category_id is provided
            if ($categoryId) {
                $serviceQuery->whereHas('categoryMaps', function ($query) use ($categoryId) {
                    $query->where('category_id', $categoryId);
                });
            }

            $serviceQuery->where('service_status', 1);

            if ($isFavourite === true) {
                $serviceQuery->whereHas('favourites', function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                });
            }

            // Apply search
            if (!empty($search)) {
                $serviceQuery->where(function ($q) use ($search) {
                    $q->where('service_name', 'LIKE', "%$search%")
                        ->orWhere('service_code', 'LIKE', "%$search%");
                });
            }

            // Apply alphabetical ordering (always, outside if)
            $serviceQuery->orderBy('service_name', 'asc');


            // PAGINATION
            $servicesPaginated = $serviceQuery->paginate($perPage);

            // Transform paginated items
            $services = $servicesPaginated->getCollection()->map(function ($service) use ($userId, $patientId) {

                // Check favourite
                $isFavourite = Favourite::where('user_id', $userId)
                    ->where('service_id', $service->id)
                    ->exists();

                // Check cart quantity only if patient_id is provided
                $quantity = 0;
                if ($patientId) {
                    $cartItem = Cart::where('patient_id', $patientId)
                        ->where('service_id', $service->id)
                        ->first();

                    $quantity = $cartItem ? $cartItem->quantity : 0;
                }

                return [
                    'id' => $service->id,
                    'service_name' => $service->service_name,
                    'service_code' => $service->service_code,
                    'description' => $service->description,
                    'mbs_price' => number_format($service->mbs_price, 2),
                    'ama_price' => (float) $service->ama_price,
                    'excluded_items' => $service->excluded_items,
                    'suggested_items' => $service->suggested_items,
                    'is_favourite' => $isFavourite,
                    'quantity' => $quantity
                ];
            });

            // Replace original collection with mapped data
            $servicesPaginated->setCollection($services);

            // Fetch patient details only if patient exists
            $patientDetails = null;
            if ($patient) {
                $patientDetails = [
                    'id' => $patient->id,
                    'fullname' => $patient->patient_name,
                    'hospital_ur_number' => $patient->hospital_ur_number,
                    'dob' => $patient->dob,
                    'gender' => $patient->gender,
                ];
            }

            $response = [
                'patient' => $patientDetails, //  Will be null if no patient_id provided

                'pagination' => [
                    'current_page'  => $servicesPaginated->currentPage(),
                    'per_page'      => $servicesPaginated->perPage(),
                    'total_pages'   => $servicesPaginated->lastPage(),
                    'total_items'   => $servicesPaginated->total(),
                    'has_more'      => $servicesPaginated->hasMorePages(),
                ],

                'services' => $servicesPaginated->items()
            ];

            // Add category info only if category_id was provided
            if ($category) {
                $response['category'] = [
                    'id' => $category->id,
                    'category_name' => $category->category_name,
                    'icon' => $category->icon ? asset($category->icon) : null,
                ];
            }

            return $this->sendResponse($response, 'Services fetched successfully.');
        } catch (\Exception $e) {
            return $this->sendError('An error occurred', $e->getMessage(), 500);
        }
    }

    public function addToCart(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'patient_id' => 'required|integer|exists:' . config('tables.patient_details') . ',id',
            'service_id' => 'required|integer|exists:' . config('tables.services') . ',id',
            'is_continue' => 'nullable|boolean',
        ]);

        if ($validated->fails()) {
            $firstError = collect($validated->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }

        try {
            // Get the service details
            $service = Service::find($request->service_id);

            if (!$service) {
                return $this->sendError('Service not found.', [], 404);
            }

            $isContinue = $request->is_continue ?? false;

            // BIDIRECTIONAL CONFLICT CHECK (Both Ways)
            if (!$isContinue) {
                $conflictingCodes = [];
                $conflictType = null;

                // ====== WAY 1: Check if current service excludes any items in cart ======
                if (!empty($service->excluded_items)) {
                    $excludedIds = explode(',', $service->excluded_items);
                    $excludedIds = array_map('trim', $excludedIds);
                    $excludedIds = array_unique($excludedIds);

                    $existingCartItems = Cart::where('patient_id', $request->patient_id)
                        ->whereIn('service_id', $excludedIds)
                        ->with('service:id,service_code,service_name')
                        ->get();

                    if ($existingCartItems->isNotEmpty()) {
                        $conflictingCodes = $existingCartItems->pluck('service.service_code')
                            ->unique()
                            ->values()
                            ->toArray();
                        $conflictType = 'current_excludes_cart';
                    }
                }

                // ====== WAY 2: Check if any cart items exclude the current service ======
                if (empty($conflictingCodes)) {
                    $cartItems = Cart::where('patient_id', $request->patient_id)
                        ->with('service')
                        ->get();

                    foreach ($cartItems as $cartItem) {
                        if ($cartItem->service && !empty($cartItem->service->excluded_items)) {
                            $cartExcludedIds = explode(',', $cartItem->service->excluded_items);
                            $cartExcludedIds = array_map('trim', $cartExcludedIds);
                            $cartExcludedIds = array_unique($cartExcludedIds);

                            // Check if current service is excluded by this cart item
                            if (in_array($request->service_id, $cartExcludedIds)) {
                                $conflictingCodes[] = $cartItem->service->service_code;
                                $conflictType = 'cart_excludes_current';
                            }
                        }
                    }

                    $conflictingCodes = array_unique($conflictingCodes);
                }

                // ====== If conflicts found, return error ======
                if (!empty($conflictingCodes)) {
                    $conflictingCodesString = implode(', ', $conflictingCodes);

                    return response()->json([
                        'success' => false,
                        'is_co_billed' => true,
                        'message' => "Service code {$service->service_code} cannot be co-billed with {$conflictingCodesString}. These items cannot be billed together.",
                        'data' => [
                            'current_service_code' => $service->service_code,
                            'conflicting_service_codes' => $conflictingCodes,
                            'conflict_type' => $conflictType, // 'current_excludes_cart' or 'cart_excludes_current'
                        ]
                    ], 409);
                }
            }

            // Check if service already in cart
            $cart = Cart::where('patient_id', $request->patient_id)
                ->where('service_id', $request->service_id)
                ->first();

            if ($cart) {
                // Increase quantity by 1
                $cart->quantity += 1;
                $cart->save();

                return response()->json([
                    'success' => true,
                    'is_co_billed' => false,
                    'data' => $cart,
                    'message' => 'Cart quantity updated successfully.'
                ], 200);
            }

            $patientId = $request->patient_id;
            $patient = PatientDetails::find($patientId);
            $patient->is_billed = 1;
            $patient->save();

            // Add new cart record with quantity = 1
            $newCart = new Cart();
            $newCart->patient_id = $request->patient_id;
            $newCart->service_id = $request->service_id;
            $newCart->quantity = 1;
            $newCart->save();

            return response()->json([
                'success' => true,
                'is_co_billed' => false,
                'data' => $newCart,
                'message' => 'Cart added successfully.'
            ], 200);
        } catch (Exception $e) {
            Log::error('Error while adding to cart: ' . $e->getMessage());
            return $this->sendError('Something Went Wrong.', [], 500);
        }
    }


    public function getCart(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|integer'
        ]);

        $userId = Auth::id();
        $patientId = $request->patient_id;

        // Ensure the patient belongs to the logged-in user
        $patient = PatientDetails::where('id', $patientId)
            ->where('user_id', $userId)
            ->first();

        if (!$patient) {
            return $this->sendError('Invalid patient ID or unauthorized access.');
        }

        // Fetch cart for that patient
        $cartItems = Cart::with('service')
            ->where('patient_id', $patientId)
            ->get();

        // Count total items in cart
        $cartCount = $cartItems->count();

        $response = [
            'cart_items' => $cartItems->map(function ($item) {
                // $item->added_on = Carbon::parse($item->created_at)->format('d/m/Y');
                $item->added_on = $item->created_at;
                return $item;
            }),
            'cart_count' => $cartCount
        ];


        return $this->sendResponse($response, 'Cart fetched successfully.');
    }

    public function deleteCart(Request $request)
    {
        // Validate request
        $validated = Validator::make($request->all(), [
            'patient_id' => 'required|integer|exists:' . config('tables.patient_details') . ',id',
            'service_id' => 'required|integer|exists:' . config('tables.services') . ',id',
        ]);

        if ($validated->fails()) {
            $firstError = collect($validated->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }

        try {
            $userId = Auth::id();

            // Ensure the patient belongs to the logged user
            $patient = PatientDetails::where('id', $request->patient_id)
                ->where('user_id', $userId)
                ->first();

            if (!$patient) {
                return $this->sendError('Invalid patient ID or unauthorized access.', [], 403);
            }

            // Check cart item exists
            $cartItem = Cart::where('patient_id', $request->patient_id)
                ->where('service_id', $request->service_id)
                ->first();

            if (!$cartItem) {
                return $this->sendError('This service is not in the cart.', [], 404);
            }

            $cartItem->delete();

            return $this->sendResponse([], 'Item removed from cart successfully.');
        } catch (\Exception $e) {
            Log::error('Error removing cart item: ' . $e->getMessage());
            return $this->sendError('Something went wrong.', [], 500);
        }
    }

    public function removeFromCart(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|integer',
            'service_id' => 'required|integer'
        ]);

        $userId = Auth::id();

        $patient = PatientDetails::where('id', $request->patient_id)
            ->where('user_id', $userId)
            ->first();

        if (!$patient) {
            return $this->sendError('Invalid patient ID or unauthorized access.');
        }

        $cart = Cart::where('patient_id', $request->patient_id)
            ->where('service_id', $request->service_id)
            ->first();

        if (!$cart) {
            return $this->sendError('This service is not in the cart.');
        }

        // If quantity > 1 decrease, else delete
        if ($cart->quantity > 1) {
            $cart->quantity -= 1;
            $cart->save();
            return $this->sendResponse($cart, 'Cart quantity decreased successfully.');
        }

        // Quantity = 1 → delete item
        $cart->delete();

        return $this->sendResponse([], 'Cart item removed successfully.');
    }


    public function getPatients(Request $request)
    {
        $user = Auth::user();

        // Start query
        $query = PatientDetails::where('user_id', $user->id)
            ->where('is_billed', 1);

        // Apply search filter if provided
        if ($request->filled('search') || $request->filled('patient_name')) {
            $searchTerm = $request->input('search') ?? $request->input('patient_name');
            $query->where('patient_name', 'like', '%' . $searchTerm . '%');
        }

        // Fetch and format results
        $patients = $query->orderBy('id', 'desc')
            ->get()
            ->map(function ($patient) {
                // $patient->added_on = Carbon::parse($patient->created_at)->format('d/m/Y, h:i A');
                $patient->added_on = $patient->created_at;
                return $patient;
            })
            ->values(); // Reset array keys

        return response()->json([
            'success' => true,
            'data' => $patients,
            'message' => 'Patients fetched successfully.'
        ]);
    }
}
