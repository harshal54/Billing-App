<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\Common_trait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminUserController extends Controller
{
    use Common_trait;
    public function index()
    {
        $allInfo = User::where('role', 2)->orderBy('id', 'desc')->paginate(10);
        return view('admin.manage-users.index', compact('allInfo'));
    }

    public function datatable(Request $request)
    {
        $query = \App\Models\User::query();
        $query->where('role', 2)->whereNull('deleted_at');
        $query->orderBy('id', 'desc');

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('first_name', 'like', "%{$keyword}%")
                    ->orWhere('last_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('phone_no', 'like', "%{$keyword}%")
                    ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$keyword}%");
            });
        }

        if ($request->start_date && $request->end_date) {
            $query->whereDate('created_at', '>=', $request->start_date)
                ->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->status !== null && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $recordsTotal = \App\Models\User::where('role', 2)->whereNull('deleted_at')->count();
        $recordsFiltered = $query->count();

        if ($request->has('order')) {
            $orderCol = $request->order[0]['column'];
            $orderDir = $request->order[0]['dir'];
            $columns = ['id', 'first_name', 'email', 'subscription_status', 'status'];
            if (isset($columns[$orderCol])) {
                $query->orderBy($columns[$orderCol], $orderDir);
            }
        }

        $start  = $request->start ?? 0;
        $length = $request->length ?? 10;

        // withExists: same rule as User::activeSubscription() (status active + not expired)
        $users = $query->withExists(['subscriptions as has_active_subscription' => function ($q) {
                $q->where('status', 'active')->where('expires_at', '>', now());
            }])
            ->skip($start)->take($length)->get();

        $data = [];
        foreach ($users as $index => $user) {
            // Status badge with current status display
            $statusBadgeClass = $user->status ? 'bg-success' : 'bg-danger';
            $statusText = $user->status ? 'Active' : 'Inactive';
            $toggleTooltip = $user->status ? 'Active - Click to Deactivate' : 'Inactive - Click to Activate';

            $data[] = [
                'DT_RowIndex' => $start + $index + 1,
                'full_name' => ($user->first_name || $user->last_name)
                    ? ucfirst($user->first_name) . ' ' . ucfirst($user->last_name)
                    : '----',
                'email'       => $user->email,
                'subscription_status' => $user->has_active_subscription
                    ? '<span class="badge bg-success">Subscribed</span>'
                    : '<span class="badge bg-danger">Unsubscribed</span>',
                'created_at'  => $user->created_at->format('d/m/Y'),
                // Status badge + toggle switch
                'status' => '
                <div class="d-flex align-items-center gap-2">
                    <span class="badge ' . $statusBadgeClass . ' status-badge-' . $user->id . '">' . $statusText . '</span>
                    <label class="switch mb-0" title="' . $toggleTooltip . '" data-user-id="' . $user->id . '">
                        <input type="checkbox" ' . ($user->status ? 'checked' : '') . '
                            onchange="updateStatus(' . $user->id . ',\'User\',\'' . route('admin.updateStatus') . '\',this)">
                        <span class="slider-table"></span>
                    </label>
                </div>',
                'action' => '
                <a href="javascript:void(0)" onclick="deleteUser(' . $user->id . ', \'' . route('admin.userDestroy') . '\')">
                    <img src="' . asset('assets/images/delete-circle-btn.svg') . '" style="width: 28px;">
                </a>
            ',
            ];
        }

        return response()->json([
            'draw'            => intval($request->draw),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }



    public function userAdd()
    {
        return view('admin.manage-users.add');
    }

    public function userSave(Request $req)
    {
        $req->validate([
            'first_name' => 'required|string|min:3|max:255|regex:/^[a-zA-Z]+$/',
            'last_name' => 'required|string|min:3|max:255|regex:/^[a-zA-Z]+$/',
            'email'      => 'required|email|unique:' . config('tables.users'),
            'phone_no'  => 'required|digits_between:9,10|unique:' . config('tables.users'),
            'password'   => 'required|min:6|max:15',
            'profile_photo'     => 'required|file|mimes:jpg,jpeg,png',
            'status'     => 'required|in:0,1',
        ]);

        $img = $this->file_upload($req->file('profile_photo'), UPLOADS . '/' . USER_PROFILE_PHOTO);

        $user = new User();
        $user->first_name = $req->first_name;
        $user->last_name  = $req->last_name;
        $user->phone_no  = $req->phone_no;
        $user->email      = $req->email;
        $user->profile_photo      = $img;
        $user->role      = 3;
        $user->status      = $req->status;
        $user->password   = Hash::make($req->password);

        if ($user->save()) {
            return redirect()->back()->with('flash-success', 'User created successfully');
        } else {
            return redirect()->back()->with('Oops! Something went wrong!');
        }
    }

    public function userEdit($id)
    {
        $singleUser = User::findOrFail($id);
        return view('admin.manage-users.edit', compact('singleUser'));
    }

    public function userUpdate(Request $req, $userId)
    {
        $req->validate([
            'first_name' => 'required|string|min:3|max:255|regex:/^[a-zA-Z]+$/',
            'last_name' => 'required|string|min:3|max:255|regex:/^[a-zA-Z]+$/',
            'phone_no'  => 'required|digits_between:9,10|unique:' . config('tables.users') . ',phone_no,' . $userId,
            'email' => 'required|email|unique:' . config('tables.users') . ',email,' . $userId,
            'password'   => 'nullable|min:6|max:15',
            'profile_photo'     => 'file|mimes:jpg,jpeg,png',
            'status'     => 'required|in:0,1',
        ]);

        $user = User::findOrFail($userId);

        $img = $user->profile_photo;

        if ($req->file('profile_photo') != '') {
            $img = $this->file_upload($req->file('profile_photo'), UPLOADS . '/' . USER_PROFILE_PHOTO);

            if ($img && $user->profile_photo && file_exists(public_path($user->profile_photo))) {
                unlink(public_path($user->profile_photo));
            }
        }

        $user->first_name = $req->first_name;
        $user->last_name  = $req->last_name;
        $user->phone_no  = $req->phone_no;
        $user->email      = $req->email;
        $user->profile_photo      = $img;
        $user->status      = $req->status;
        $user->password   = $req->password ? Hash::make($req->password) : $user->password;

        if ($user->save()) {
            return redirect()->back()->with('flash-success', 'User updated successfully');
        } else {
            return redirect()->back()->with('Oops! Something went wrong!');
        }
    }

    public function userDestroy(Request $request)
    {
        $id = $request->id; // AJAX se id aayega
        $user = \App\Models\User::find($id);

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found'
            ]);
        }

        $user->patientDetails()->delete();
        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'User deleted successfully'
        ]);
    }

    public function checkEmail(Request $request)
    {
        $email = $request->input('email');
        $userId = $request->input('user_id');

        $exists = User::where('email', $email)
            ->where('id', '!=', $userId) // ignore current user
            ->exists();

        return $exists ? response()->json(false) : response()->json(true);
    }

    public function checkPhone(Request $request)
    {
        $phone = $request->input('phone_no');
        $userId = $request->input('user_id');

        $exists = User::where('phone_no', $phone)
            ->where('id', '!=', $userId) // ignore current user
            ->exists();

        return $exists ? response()->json(false) : response()->json(true);
    }
}
