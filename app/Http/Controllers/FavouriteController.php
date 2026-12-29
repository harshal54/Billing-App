<?php

namespace App\Http\Controllers;

use App\Http\Controllers\api\v1\BaseApiController;
use Illuminate\Http\Request;
use App\Models\Favourite;
use App\Models\PatientDetails;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FavouriteController extends BaseApiController
{
    public function addFavourite(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'service_id' => 'required|exists:' . config('tables.services') . ',id'
        ]);

        if ($validated->fails()) {
            $firstError = collect($validated->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }

        $userId = Auth::id();
        $serviceId = $request->service_id;

        // Check if already favourited
        $already = Favourite::where('user_id', $userId)
            ->where('service_id', $serviceId)
            ->first();

        if ($already) {
            return $this->sendError("Already added to favourites.", [], 409);
        }

        // Add new favourite
        $favourite = Favourite::create([
            'user_id' => $userId,
            'service_id' => $serviceId
        ]);

        return $this->sendResponse($favourite, 'Added to favourites successfully.');
    }

    public function getFavourites(Request $request)
    {
        $userId = Auth::id();
        $search = $request->input('search'); // optional search string

        // Query favourites with service
        $favouritesQuery = Favourite::with('service')
            ->where('user_id', $userId);

        // Apply search filter if provided
        if (!empty($search)) {
            $favouritesQuery->whereHas('service', function ($query) use ($search) {
                $query->where('service_name', 'LIKE', "%$search%");
            });
        }

        $favourites = $favouritesQuery->get();

        $response = [
            'favourites' => $favourites,
        ];

        // Optional patient details
        if ($request->has('patient_id')) {
            $patient = PatientDetails::where('id', $request->patient_id)
                ->where('user_id', $userId)
                ->first();

            if ($patient) {
                $response['patient'] = $patient;
            }
        }

        return $this->sendResponse($response, 'Favourites fetched successfully.');
    }




    public function removeFavourite(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'service_id' => 'required|integer|exists:' . config('tables.services') . ',id',
        ]);

        if ($validated->fails()) {
            return $this->sendError($validated->errors()->first(), [], 422);
        }

        $userId = Auth::id();
        $serviceId = $request->service_id;

        $fav = Favourite::where('user_id', $userId)
            ->where('service_id', $serviceId)
            ->first();

        if (!$fav) {
            return $this->sendError('Not found in favourites.', [], 404);
        }

        $fav->delete();

        return $this->sendResponse([], 'Removed from favourites successfully.');
    }

    public function toggleFavourite(Request $request)
    {
        // Validate request
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|integer|exists:' . config('tables.services') . ',id',
            'is_favourite' => 'required|boolean', // true = add, false = remove
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), [], 422);
        }

        $userId = Auth::id();
        $serviceId = $request->service_id;
        $isFavourite = $request->is_favourite;

        try {
            // Check if the service is already a favourite
            $favourite = Favourite::where('user_id', $userId)
                ->where('service_id', $serviceId)
                ->first();

            if ($isFavourite) {
                // Add to favourites if not already
                if ($favourite) {
                    return $this->sendResponse([
                        'is_favourite' => true
                    ], 'Already in favourites');
                }

                // Add the favourite only if it doesn't exist
                Favourite::create([
                    'user_id' => $userId,
                    'service_id' => $serviceId,
                ]);

                return $this->sendResponse([
                    'is_favourite' => true
                ], 'Added to favourites successfully.');
            } else {
                // Remove from favourites if exists
                if (!$favourite) {
                    return $this->sendResponse([
                        'is_favourite' => false
                    ], 'Not in favourites');
                }

                // Remove the favourite
                $favourite->delete();

                return $this->sendResponse([
                    'is_favourite' => false
                ], 'Removed from favourites successfully.');
            }
        } catch (\Exception $e) {
            return $this->sendError('An error occurred.', $e->getMessage(), 500);
        }
    }

    public function push(Request $request)
    {
        $results = [];

        foreach ($request->changes as $change) {

            $modelClass = sync_model_for($change['tableName']);

            if (! $modelClass) {
                $results[] = [
                    'recordId' => $change['recordId'],
                    'error' => "Unknown table {$change['tableName']}",
                ];
                continue;
            }

            try {
                DB::beginTransaction();

                switch ($change['operation']) {

                    case 'CREATE':
                        $record = $modelClass::create($change['data']);
                        break;

                    case 'UPDATE':
                        $record = $modelClass::findOrFail($change['data']['id']);
                        $record->update($change['data']);
                        break;

                    case 'DELETE':
                        $record = $modelClass::findOrFail($change['data']['id']);
                        $record->delete();
                        break;
                }

                DB::commit();

                $results[] = [
                    'recordId' => $change['recordId'],      // local temp id
                    'serverId' => $record->id ?? null,      // real DB id
                    'serverUpdatedAt' => strtotime($record->updated_at ?? now()),
                    'error' => null,
                ];
            } catch (\Throwable $e) {

                DB::rollBack();

                $results[] = [
                    'recordId' => $change['recordId'],
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'success' => true,
            'results' => $results,
        ];
    }

    public function pull(Request $request)
    {
        // if no timestamp provided → treat as first-time sync
        $timestamp = $request->lastSyncAt
            ? Carbon::createFromTimestamp($request->lastSyncAt)
            : Carbon::createFromTimestamp(0); // start from beginning

        $changes = [];

        foreach ($request->tables as $table) {

            $modelClass = sync_model_for($table);
            if (! $modelClass) continue;

            $created = $modelClass::where('created_at', '>', $timestamp)->get();

            $updated = $modelClass::where('updated_at', '>=', $timestamp)
                ->where('created_at', '<=', $timestamp)
                ->get();

            $deleted = $modelClass::where('deleted_at', '>', $timestamp)
                ->pluck('id');

            $changes[$table] = [
                'created' => $created,
                'updated' => $updated,
                'deleted' => $deleted,
            ];
        }

        return [
            'timestamp' => now()->timestamp,
            'changes' => $changes,
        ];
    }
}
