<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\api\v1\BaseApiController;
use App\Models\PatientDetails;
use App\Models\Service;
use App\Models\ServiceCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class GetAllData extends BaseApiController
{
    /**
     * Get all categories and services in alphabetical order
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllData(Request $request)
    {
        try {
            // Validate input
            $request->validate([
                'patient_id' => 'nullable|integer|exists:' . config('tables.patient_details') . ',id',
            ]);

            $userId = Auth::id();
            $patientId = $request->patient_id;


            // Fetch patient details if patient_id is provided
            $patient = null;
            if ($patientId) {
                $patient = PatientDetails::where('id', $patientId)
                    ->where('user_id', $userId)
                    ->first();

                if (!$patient) {
                    return $this->sendError('Invalid patient ID or unauthorized access.', [], 401);
                }
            }

            // Get all active root categories (no parent) with their children
            $categories = ServiceCategories::whereNull('parent_id')
                ->where('category_status', 1)
                ->with('childrenRecursive')
                ->orderBy('category_name', 'asc')
                ->get();

            // Map categories to include hierarchy
            $categoriesData = $categories->map(function ($category) {
                return $this->mapCategoryWithChildren($category);
            });

            // Get all active services
            $servicesQuery = Service::where('service_status', 1)
                ->with('categoryMap.category')
                ->orderBy('service_name', 'asc');

            // Eager load favourites if userId exists
            if ($userId && $patientId) {
                $servicesQuery->with(['favourites' => function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                }]);

                // Eager load cart items if patientId exists
                $servicesQuery->with(['carts' => function ($query) use ($patientId) {
                    $query->where('patient_id', $patientId);
                }]);
            }

            $services = $servicesQuery->get();

            // Map services data
            $servicesData = $services->map(function ($service) use ($userId, $patientId) {
                // Get category from the relationship
                $category = $service->categoryMap && $service->categoryMap->category
                    ? $service->categoryMap->category
                    : null;

                $categoryId = $category ? $category->id : null;
                $categoryName = $category ? $category->category_name : null;

                // Get the full parent hierarchy
                $hierarchy = $categoryId ? $this->getCategoryHierarchy($categoryId) : [];

                // Check using loaded relationship
                $isFavourite = false;
                $quantity = 0;

                if ($userId && $patientId) {
                    $isFavourite = $service->favourites->isNotEmpty();

                    if ($service->carts->isNotEmpty()) {
                        $quantity = $service->carts->first()->quantity;
                    }
                }

                return [
                    'type' => 'service',
                    'id' => $service->id,
                    'name' => $service->service_name,
                    'service_code' => $service->service_code,
                    'mbs_description' => $service->description,
                    'mbs_price' => number_format($service->mbs_price, 2),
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

            // Combine categories and services
            $allData = collect([
                'categories' => $categoriesData->values(),
                'services' => $servicesData->values(),
            ]);

            $response = [
                'total_categories' => $categoriesData->count(),
                'total_services' => $servicesData->count(),
                'data' => $allData,
            ];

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


            return $this->sendResponse($response, 'All categories and services fetched successfully.');
        } catch (\Exception $e) {
            Log::error('Error fetching all data: ' . $e->getMessage());
            return $this->sendError('An error occurred.', $e->getMessage(), 500);
        }
    }

    /**
     * Get category hierarchy from bottom to top
     * 
     * @param int $categoryId
     * @return array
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

    /**
     * Map category with all its children recursively
     * 
     * @param ServiceCategories $category
     * @return array
     */
    private function mapCategoryWithChildren($category)
    {
        $mapped = [
            'type' => 'category',
            'id' => $category->id,
            'name' => $category->category_name,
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

            // Sort subcategories alphabetically by category_name
            $sortedChildren = $category->childrenRecursive->sortBy('category_name')->values();

            $mapped['subcategories'] = $sortedChildren->map(function ($child) {
                return $this->mapCategoryWithChildren($child);
            })->values()->all();
        } else {
            $mapped['has_subcategories'] = false;
            $mapped['subcategory_count'] = 0;
            $mapped['subcategories'] = [];
        }

        return $mapped;
    }
}
