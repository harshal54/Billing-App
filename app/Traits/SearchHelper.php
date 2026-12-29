<?php

namespace App\Traits;

use App\Models\Service;
use App\Models\ServiceCategories;
use App\Models\Favourite;
use App\Models\Cart;

trait SearchHelper
{
    /**
     * Search categories by name
     * 
     * @param string $search
     * @return \Illuminate\Support\Collection
     */
    protected function searchCategories($search)
    {
        $matchedCategories = ServiceCategories::where('category_status', 1)
            ->where('category_name', 'like', "%{$search}%")
            ->with(['parent'])
            ->orderBy('category_name', 'asc')
            ->get();

        return $matchedCategories->map(function ($matched) use ($search) {
            return $this->mapCategoryWithChildren($matched, $search);
        });
    }
    /**
     * Search services by name or code
     * 
     * @param string $search
     * @param int|null $userId
     * @param int|null $patientId
     * @return \Illuminate\Support\Collection
     */
    // protected function searchServices($search, $userId = null, $patientId = null)
    // {
    //     $serviceQuery = Service::where('service_status', 1)
    //         ->where(function ($query) use ($search) {
    //             $query->where('service_name', 'LIKE', "%{$search}%")
    //                 ->orWhere('service_code', 'LIKE', "%{$search}%");
    //         })
    //         ->with('categoryMap.category') // Load the category through categoryMap relationship
    //         ->orderBy('service_name', 'asc'); // ⭐ CRITICAL FIX: Moved outside the where()


    //     $services = $serviceQuery->get();

    //     return $services->map(function ($service) use ($userId, $patientId) {
    //         // Check if service is favourite
    //         $isFavourite = false;
    //         if ($userId) {
    //             $isFavourite = Favourite::where('user_id', $userId)
    //                 ->where('service_id', $service->id)
    //                 ->exists();
    //         }

    //         // Check cart quantity only if patient_id is provided
    //         $quantity = 0;
    //         if ($patientId) {
    //             $cartItem = Cart::where('patient_id', $patientId)
    //                 ->where('service_id', $service->id)
    //                 ->first();

    //             $quantity = $cartItem ? $cartItem->quantity : 0;
    //         }

    //         // Get primary category for the service
    //         $primaryCategory = $service->categoryMaps()->with('category')->first();

    //         $serviceData = [
    //             'type' => 'service',
    //             'id' => $service->id,
    //             'name' => $service->service_name,
    //             'service_code' => $service->service_code,
    //             'mbs_description' => $service->description,
    //             'mbs_price' => number_format($service->mbs_price, 2),
    //             'ama_price' => (float) $service->ama_price,
    //             'excluded_items' => $service->excluded_items,
    //             'suggested_items' => $service->suggested_items,
    //             'is_favourite' => $isFavourite,
    //             'quantity' => $quantity,
    //         ];

    //         // Add category info if available
    //         if ($primaryCategory && $primaryCategory->category) {
    //             $serviceData['category_id'] = $primaryCategory->category->id;
    //             $serviceData['category_name'] = $primaryCategory->category->category_name;
    //         }

    //         return $serviceData;
    //     });
    // }


    protected function searchServices($search, $userId = null, $patientId = null)
    {
        $serviceQuery = Service::where('service_status', 1)
            ->where(function ($query) use ($search) {
                $query->where('service_name', 'LIKE', "%{$search}%")
                    ->orWhere('service_code', 'LIKE', "%{$search}%");
            })
            ->with('categoryMap.category') // ✅ Eager load relationship
            ->orderBy('service_name', 'asc');

        $services = $serviceQuery->get();

        return $services->map(function ($service) use ($userId, $patientId) {
            // Check if service is favourite
            $isFavourite = false;
            if ($userId) {
                $isFavourite = Favourite::where('user_id', $userId)
                    ->where('service_id', $service->id)
                    ->exists();
            }

            // Check cart quantity only if patient_id is provided
            $quantity = 0;
            if ($patientId) {
                $cartItem = Cart::where('patient_id', $patientId)
                    ->where('service_id', $service->id)
                    ->first();

                $quantity = $cartItem ? $cartItem->quantity : 0;
            }

            // ✅ Use the already loaded relationship (singular, not plural)
            $primaryCategory = $service->categoryMap;

            $serviceData = [
                'type' => 'service',
                'id' => $service->id,
                'name' => $service->service_name,
                'service_code' => $service->service_code,
                'mbs_description' => $service->description,
                'mbs_price' => number_format($service->mbs_price, 2),
                'ama_price' => (float) $service->ama_price,
                'excluded_items' => $service->excluded_items,
                'suggested_items' => $service->suggested_items,
                'is_favourite' => $isFavourite,
                'quantity' => $quantity,
            ];

            // Add category info if available
            if ($primaryCategory && $primaryCategory->category) {
                $serviceData['category_id'] = $primaryCategory->category->id;
                $serviceData['category_name'] = $primaryCategory->category->category_name;
            }

            return $serviceData;
        });
    }

    /**
     * Combine and paginate search results
     * 
     * @param \Illuminate\Support\Collection $categories
     * @param \Illuminate\Support\Collection $services
     * @param int $page
     * @param int $perPage
     * @return array
     */
    protected function paginateSearchResults($categories, $services, $page = 1, $perPage = 10)
    {
        // ⭐ Convert collections to arrays before merging
        $categoryArray = $categories->toArray();
        $serviceArray = $services->toArray();

        // ⭐ Merge arrays and convert back to collection
        $results = collect(array_merge($categoryArray, $serviceArray));

        // Manual pagination
        $total = $results->count();
        $offset = ($page - 1) * $perPage;
        $paginatedResults = $results->slice($offset, $perPage)->values();

        return [
            'results' => $paginatedResults,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
                'total_items' => $total,
                'has_more' => ($offset + $perPage) < $total,
            ],
            'meta' => [
                'categories_count' => $categories->count(),
                'services_count' => $services->count(),
            ]
        ];
    }
}
