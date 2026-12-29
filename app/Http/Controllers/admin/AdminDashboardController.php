<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Traits\Common_trait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\ServiceCategories;
use App\Models\TransactionHistory;
use App\Models\UserSubscription;

class AdminDashboardController extends Controller
{
    use Common_trait;
    public function index()
    {
        $userCount = User::where('role', 2)->whereNull('deleted_at')->count();
        $categoryCount = ServiceCategories::where('deleted_at', null)->count();
        // Count only users who still exist and have a currently valid active subscription
        $transactionCount = UserSubscription::where('status', 'active')
            ->where('expires_at', '>', now())
            ->whereHas('user', fn($q) => $q->where('role', 2)->whereNull('deleted_at'))
            ->distinct('user_id')
            ->count('user_id');
        $serviceCount = Service::where('deleted_at', null)->count();
        return view('admin.dashboard.index', compact('userCount', 'categoryCount', 'transactionCount', 'serviceCount'));
    }

public function updateStatus(Request $request)
{
    try {
        $id     = $request->input('id');
        $model  = $request->input('model');

        $modelClass = "App\\Models\\" . $model;

        if (!class_exists($modelClass)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid data'], 400);
        }

        // FIRST define $data by finding the record
        $data = $modelClass::find($id);

        if (!$data) {
            return response()->json(['status' => 'error', 'message' => 'Data not found'], 404);
        }

        // THEN toggle the status
        $data->status = !$data->status;
        $data->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Status updated successfully',
            'new_status' => $data->status
        ]);

    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => 'Something went wrong: ' . $e->getMessage()], 500);
    }
}
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|string|min:6|max:15|confirmed',
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect']);
        }

        $user->password = Hash::make($request->new_password);

        if ($user->save()) {
            return redirect()->back()->with('flash-success', 'Password updated successfully');
        } else {
            return redirect()->back()->with('flash-error', 'Oops! Something went wrong!');
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = auth()->user();

            $fullName = $request->name;
            $user->first_name = $fullName ?? '';

            // Handle profile photo upload
            if ($request->hasFile('profile_photo')) {
                $img = $this->file_upload($request->file('profile_photo'), UPLOADS . '/' . USER_PROFILE_PHOTO);

                if ($img) {
                    // Delete old photo if exists
                    if ($user->profile_photo && file_exists(public_path($user->profile_photo))) {
                        unlink(public_path($user->profile_photo));
                    }

                    $user->profile_photo = $img;
                }
            }

            if ($user->save()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Profile updated successfully!'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Oops! Something went wrong!'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }
}
