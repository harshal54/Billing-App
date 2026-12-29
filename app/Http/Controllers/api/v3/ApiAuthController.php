<?php

namespace App\Http\Controllers\api\v3;

use App\Http\Controllers\api\v1\BaseApiController;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\Verification;
use App\Traits\Common_trait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Mail\OtpMail;
use App\Mail\WelcomeMail;
use App\Models\Designation;
use App\Models\Roles;
use App\Models\UserSubscription;
use Exception;
use Illuminate\Validation\Rules\Password as RulesPassword;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use App\Notifications\CustomResetPasswordNotification;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;

class ApiAuthController extends BaseApiController
{

    use Common_trait, \App\Traits\HandlesBillingEmails;


    public function signup(Request $req)
    {

        $v = Validator::make($req->all(), [
            // 'fullname' => 'required|string|max:100|min:2',
            'email' => [
                'required',
                'email',
                Rule::unique(User::class, 'email')->whereNull('deleted_at'),
            ],
            // 'language' => 'required|in:1,2',
            'password' => [
                'required',
                'string',
                'min:6',
                'max:15',
                'confirmed',
                RulesPassword::min(6)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'device_id' => 'required|string',
            'device_type' => 'required|string',
        ], [
            'password.required' => 'A password is required.',
            'password.min' => 'The password must be at least 6 characters long.',
            'password.max' => 'The password may not be greater than 15 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.mixedCase' => 'The password must contain both uppercase and lowercase letters.',
            'password.numbers' => 'The password must contain at least one number.',
            'password.symbols' => 'The password must contain at least one special character.',
        ]);
        if ($v->fails()) {
            $firstError = collect($v->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }
        try {
            $validated = $v->validated();
            if (!isset($validated['email'])) {
                return $this->sendError('Email is required', [], 422);
            }
            $email = strtolower($validated['email']);
            $deviceId = $validated['device_id'];
            $existingUser = User::where('email', $email)->whereNull('deleted_at')->first();
            if ($existingUser) {
                return $this->sendError('This email is already registered.', [], 422);
            }
            $isVerified = Verification::where('value', $email)
                ->where('device_id', $deviceId)
                ->where('type', 1)
                ->where('status', 1)
                ->exists();
            if (!$isVerified) {
                $otp = rand(1000, 9999);
                $expiryTime = Carbon::now()->addMinutes(10);
                $verification = Verification::updateOrCreate(
                    [
                        'value' => $email,
                        'device_id' => $deviceId,
                        'type' => 1
                    ],
                    [
                        'device_type' => $validated['device_type'],
                        'otp' => $otp,
                        'expires_at' => $expiryTime,
                        'otp_type' => 1,
                        'status' => 0
                    ]
                );
                if ($verification) {
                    $this->sendEmail($email, new OtpMail($otp));
                    return $this->sendResponse(null, 'An OTP has been sent to your email address. Please verify it to complete the signup process.');
                }
            }
            // Remove leftover soft-deleted rows for this email so the address can be reused
            User::where('email', $email)->whereNotNull('deleted_at')->delete();

            $user = User::create([
                // 'first_name' => $validated['fullname'],
                'email' => $email,
                'password' => Hash::make($validated['password']),
                // 'role' => 2,
                // 'language' => $validated['language'],
                'status' => 1,
                'device_id' => $deviceId,
            ]);

            $expiryDate = Carbon::now()->addDays(30);

            UserSubscription::create([
                'user_id'         => $user->id,
                'subscription_id' => 4,
                'transaction_id'  => null,
                'originalTransactionId' => 'free_trial_' . Str::random(10),
                'payment_gateway' => $validated['device_type'],
                'subscribed_at'   => now(),
                'expires_at'      => $expiryDate,
                'is_recurring'    => 0,
                'amount'          => 0,
                'currency'        => 'AUD',
                'status'          => 'active',
                'transaction_type'=> 0,
            ]);

            // Update user
            $user->update([
                'bill_count'    => 30,
                'is_subscribed' => 1,
                'is_trial_popup_shown' => 1 // mark as shown
            ]);

            $token = $user->createToken(config('app.secret.key'))->plainTextToken;
            // $lastToken = $user->tokens()->latest()->first();
            // if ($lastToken) {
            //     $user->last_token_id = $lastToken->id;
            //     $user->save();
            // }
            Mail::to($user->email)->send(new WelcomeMail($user));
            Verification::where('value', $email)
                ->where('device_id', $deviceId)
                ->where('type', 1)
                ->delete();
            return $this->sendResponse([
                'user' => new UserResource($user),
                'token' => $token,
                'show_trial_popup' => true
            ], 'User registered successfully');
        } catch (\Exception $e) {
            return $this->sendError('Some error occurred', [$e->getMessage()], 500);
        }
    }



    public function sendOtpVerification(Request $req)
    {
        $v = Validator::make($req->all(), [
            'value' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        return;
                    }
                    if (!ctype_digit($value)) {
                        $fail('The value must be a valid email .');
                    }
                },
            ],
            'type' => 'required|in:email',
            'device_type' => 'required|in:android,ios',
            'device_id' => 'required',
        ]);
        if ($v->fails()) {
            $firstError = collect($v->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }
        if (!filter_var($req->value, FILTER_VALIDATE_EMAIL)) {
            return $this->sendError('Invalid email address', [], 400);
        }
        $otp = rand(1000, 9999);
        $expiryTime = Carbon::now()->addMinutes(10);
        $verification = Verification::where('value', strtolower($req->value))
            ->where('type', 1)
            ->where('device_id', $req->device_id)
            ->first();
        if ($verification && $verification->status == 1) {
            return $this->sendError('This Email is already verified', [], 400);
        }
        if ($verification) {
            if ($verification->device_id == $req->device_id) {
                $verification->otp = $otp;
                $verification->expires_at = $expiryTime;
                $verification->otp_type = 1;
                $verification->save();
            } else {
                $verification = new Verification();
                $verification->value = strtolower($req->value);
                $verification->type = 1; //1 = email verify
                $verification->device_type = $req->device_type;
                $verification->device_id = $req->device_id;
                $verification->otp = $otp;
                $verification->expires_at = $expiryTime;
                $verification->otp_type = 1;
                $verification->save();
            }
        } else {
            $verification = new Verification();
            $verification->value = strtolower($req->value);
            $verification->type = 1;
            $verification->device_type = $req->device_type;
            $verification->device_id = $req->device_id;
            $verification->otp = $otp;
            $verification->expires_at = $expiryTime;
            $verification->otp_type = 1;
            $verification->save();
        }
        if ($req->type == 'email') {
            $this->sendEmail($req->value, new OtpMail($otp));
            return $this->sendResponse($verification->value, 'OTP sent successfully via email');
        }
    }
    public function verifyOtp(Request $req)
    {
        $v = Validator::make($req->all(), [
            'value' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        return;
                    }
                    if (!ctype_digit($value)) {
                        $fail('The value must be a valid email .');
                    }
                },
            ],
            'type' => 'required|in:email',
            'otp' => 'required',
            'device_type' => 'required|in:android,ios',
            'device_id' => 'required',
        ]);
        if ($v->fails()) {
            $firstError = collect($v->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }
        try {
            if (!filter_var($req->value, FILTER_VALIDATE_EMAIL)) {
                return $this->sendError('Invalid email address', [], 400);
            }
            $otpRecord = Verification::where('value', strtolower($req->value))
                ->where('otp_type', 1)
                ->where('device_id', $req->device_id)
                ->orderBy('created_at', 'desc')
                ->first();


            if (!$otpRecord) {
                return $this->sendError('Account not found', [], 400);
            }
            if ($otpRecord->status == 1) {
                return $this->sendError('This account is already verified', [], 400);
            }

            if ($otpRecord->otp !== $req->otp) {
                return $this->sendError('Invalid OTP', [], 400);
            }
            if ($otpRecord->expires_at && Carbon::now()->gt($otpRecord->expires_at)) {
                return $this->sendError('OTP has expired', [], 400);
            }
            $otpRecord->status = 1;
            $otpRecord->save();
        } catch (\Exception $e) {
            return $this->sendError('Something went wrong', [$e->getMessage()], 500);
        }
        return $this->sendResponse($otpRecord->value, message: 'OTP verified successfully');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_type' => 'required|in:android,ios',
            'device_id' => 'required|string',
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

       $user = User::with('activeSubscription.package')
        ->where('email', $request->email)
        ->whereNull('deleted_at')
        ->first();


        if (!$user) {
            return $this->sendError('User does not exists', [], 401);
        }

        // Check password
        if (!Hash::check($request->password, $user->password)) {
            return $this->sendError('Invalid credentials', [], 401);
        }


        $showTrialPopup = false;

        if (!$user->is_trial_popup_shown) {
            $showTrialPopup = true;

            $user->is_trial_popup_shown = 1;
            $user->save();
        }


        $user->tokens->each(function ($token) {
            $token->delete(); // This deletes all previous tokens
        });

        $user->device_type = $request->device_type;
        $user->device_id = $request->device_id;

        if ($user->save()) {
            $token = $user->createToken(config('app.secret.key'))->plainTextToken;
            $result = array_merge((new UserResource($user))->toArray(request()),   ['token' => $token, 'show_trial_popup' => $showTrialPopup]);

            return $this->sendResponse($result, 'User login successfully');
        } else {
            return $this->sendError('Some error occured', [], 404);
        }
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return $this->sendError('User unauthenticated', [], 401);
        }

        $token = $user->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        $user->device_id = null;
        $user->device_type = null;
        $user->save();

        return $this->sendResponse([], 'Logout successful');
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password'        => 'required',
            'new_password'            => 'required|string|min:6|max:15|confirmed',
        ], [
            'new_password.confirmed'  => 'New password confirmation does not match.',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), [], 422);
        }

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->sendError('Current password is incorrect', ['current_password' => ['Current password is incorrect']], 422);
        }

        // Prevent same new password
        if (Hash::check($request->new_password, $user->password)) {
            return $this->sendError('New password cannot be the same as the current password', [
                'new_password' => ['New password cannot be the same as the current password']
            ], 422);
        }

        $user->password = Hash::make($request->new_password);

        if ($user->save()) {
            return $this->sendResponse([], 'Password updated successfully');
        } else {
            return $this->sendError('Oops! Something went wrong!', [], 500);
        }
    }


    public function forgotPassword(Request $request): JsonResponse
    {
        try {
            $table = config('tables.users');
            $validator = Validator::make(
                $request->all(),
                [
                    'email' => "required|email|exists:$table,email",
                ],
                [
                    'email.exists' => 'Email id not registered in our system.',
                ]
            );

            if ($validator->fails()) {
                return $this->sendError($validator->errors()->first(), null, 422);
            }

            $user = User::where('email', $request->email)->first();

            // Generate token
            $token = Str::random(64);

            // Store token in password_resets table
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $request->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => Carbon::now()
                ]
            );

            // Send custom reset mail
            $resetUrl = env('APP_FRONTEND_URL') . "reset-password?token=$token&email=" . urlencode($user->email);
            $user->notify(new CustomResetPasswordNotification($resetUrl, $user));

            return $this->sendResponse([], 'Reset password link sent successfully.');
        } catch (\Exception $e) {
            return $this->sendError('Something went wrong', $e->getMessage(), 500);
        }
    }

    public function showResetForm(Request $request)
    {
        $token = $request->query('token');
        $email = $request->query('email');
        $tokenExists = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (!$tokenExists) {
            return view('reset-password', ['isExpired' => true, 'email' => $email]);
        }
        return view('reset-password', ['token' => $token, 'email' => $email, 'isExpired' => false]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => [
                'required',
                'string',
                'min:6',
                'max:15',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/'
            ],
        ], [
            'password.required'  => 'The password field is required.',
            'password.min'       => 'The password must be at least 8 characters.',
            'password.max'       => 'The password must not exceed 15 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.regex'     => 'Password must include uppercase, lowercase, number, and special character.',
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) use ($request) {
            if (Hash::check($password, $user->password)) {
                throw ValidationException::withMessages(['password' => ['You cannot reuse your old password. Please choose a different one.'],]);
            }
            $user->forceFill(['password' => Hash::make($password),])->save();
        });
        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('thankyou')->with('message', 'Your password has been reset successfully. You can now log in to the app with your new password.');
        }
        return back()->withErrors(['email' => [__($status)]]);
    }

    public function resetPassword(Request $req)
    {
        $v = Validator::make($req->all(), [
            'email' => 'required|email',
            'password' => [
                'required',
                'min:8',
                'max:15',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/'
            ],
            'device_type' => 'required|in:1,2',
            'device_id' => 'required',
        ], [
            'password.required' => 'The password field is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.max' => 'Password must not exceed 15 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
            'password.regex' => 'Password must include uppercase, lowercase, number, and special character.',
        ]);
        if ($v->fails()) {
            $firstError = collect($v->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }
        $user = User::where('email', strtolower($req->email))->first();
        if (!$user) {
            return $this->sendError(__('messages.not_found', ['item' => 'User']), [], 404);
        }
        if ($user->status == 0) {
            return $this->sendError(__('messages.account_is_deactivate'), null, 403);
        }
        if (Hash::check($req->password, $user->password)) {
            return $this->sendError(__('messages.you_cannot_reuse_your_old_password'), [], 422);
        }
        $user->password = Hash::make($req->password);
        $user->save();
        return $this->sendResponse([], __('messages.password_reset_successful'));
    }

    public function profile(Request $request)
    {
        $user = $request->user()->load('designation');

        // Fetch active subscription with package
        $activeSubscription = UserSubscription::with('package')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->latest('expires_at')
            ->first();

        if ($activeSubscription && $activeSubscription->package) {
            $user->is_subscribed = 1;

            $user->subscription = [
                'subscription_id' => $activeSubscription->id,
                'plan_name'       => $activeSubscription->package->plan_name,
                'amount'          => $activeSubscription->package->amount,
                'product_id'      => $activeSubscription->package->product_id,
                'expires_at'      => $activeSubscription->expires_at,
            ];
        } else {
            $user->is_subscribed = 0;
            $user->subscription = null;
        }

        return $this->sendResponse($user, "User profile fetched successfully.");
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $this->prepareBillingEmails($request);

        $request->validate([
            'fullname' => 'sometimes|string|max:50',
            'billing_email' => 'sometimes|string|max:50',
            'billing_emails' => 'sometimes|array|min:1|max:' . User::MAX_BILLING_EMAILS,
            'billing_emails.*' => 'required|string|email|max:100|distinct',
            'role_id' => 'required|integer|exists:' . config('tables.designations') . ',id',
            'profile_photo' => 'sometimes|file|image|mimes:jpg,jpeg,png,heic|max:2048',
        ], [
            'billing_emails.max' => 'You can add up to ' . User::MAX_BILLING_EMAILS . ' billing email addresses.',
            'billing_emails.*.email' => 'Please enter a valid billing email address.',
            'billing_emails.*.distinct' => 'Billing email addresses must be unique.',
        ]);

        // Update basic fields
        $user->first_name = ucwords(strtolower($request->fullname)) ?? ucwords(strtolower($user->first_name));
        if ($request->has('billing_emails')) {
            // New app: full list, first = primary (To), rest = CC
            $user->setBillingEmails($request->input('billing_emails'));
        } elseif ($request->filled('billing_email')) {
            // Older app versions: update primary only, keep existing CC list
            $user->billing_email = $request->billing_email;
        }
        $user->designation_id = $request->role_id ?? $user->role;
        $user->is_profile_setup = 1;

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {

            // Delete old image if exists
            if (!empty($user->profile_photo)) {
                $oldPath = public_path($user->profile_photo);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            // Save new file
            $file = $request->file('profile_photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile_photo'), $filename);

            $user->profile_photo = 'uploads/profile_photo/' . $filename;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => "Profile updated successfully",
            'data' => $user
        ]);
    }


    public function setupProfile(Request $request)
    {
        $user = $request->user();

        $this->prepareBillingEmails($request);

        $request->validate([
            'fullname' => 'nullable|sometimes|string|max:50',
            'billing_email' => 'required|sometimes|string|max:50',
            'billing_emails' => 'sometimes|array|min:1|max:' . User::MAX_BILLING_EMAILS,
            'billing_emails.*' => 'required|string|email|max:100|distinct',
            'profile_photo' => 'nullable|sometimes|file|image|mimes:jpg,jpeg,png,heic|max:2048',
            'role_id' => 'nullable|integer|exists:' . config('tables.designations') . ',id',
        ]);

        // Update basic fields
        $user->first_name = ucwords(strtolower($request->fullname));
        if ($request->has('billing_emails')) {
            $user->setBillingEmails($request->input('billing_emails'));
        } else {
            $user->billing_email = $request->billing_email;
        }
        $user->profile_photo  = $request->profile_photo;
        $user->role  = 2;
        $user->designation_id  = $request->role_id;
        $user->is_profile_setup  = 1;

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            $file = $request->file('profile_photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile_photo'), $filename);

            // Save path in database
            $user->profile_photo = 'uploads/profile_photo/' . $filename;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => "Profile created successfully.",
            'data' => [
                'id' => $user->id,
                'fullname' => $user->first_name,
                'billing_email' => $user->billing_email,
                'billing_emails' => $user->billing_emails,
                'role' => $user->role,
                'profile_photo' => $user->profile_photo ? url($user->profile_photo) : null,
            ]
        ]);
    }

    public function deleteUser(Request $request)
    {
        $auth = Auth::user();
        if (!$auth) {
            return $this->sendError('Unauthorized', [], 401);
        }
        try {
            $user = User::find($auth->id);
            DB::beginTransaction();
            $user?->currentAccessToken()?->delete();
            $user?->tokens()?->delete();
            $user->delete();
            DB::commit();
            return $this->sendResponse([], 'User deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Failed to delete user', $e->getMessage(), 500);
        }
    }

    public function getRole()
    {
        $designations = Designation::where('designation_status', 1)->get();
        return $this->sendResponse($designations, 'Designations fetched successfully.');
    }

    public function getDecryptedPatients()
    {
        try {
            $patients = \App\Models\PatientDetails::onlyTrashed()
                ->orderBy('id', 'DESC')
                ->whereNotNull('dob')
                ->get();

            $data = $patients->map(function ($patient) {

            return [
                'id' => $patient->id,
                'local_id' => $patient->local_id,

                'patient_name' => $this->safeDecrypt($patient->patient_name),
                'dob'          => $this->safeDecrypt($patient->dob),
                'gender'       => $patient->gender,
                'health_fund_membership_number' => $this->safeDecrypt($patient->health_fund_membership_number),
                'hospital_ur_number'       => $this->safeDecrypt($patient->hospital_ur_number),
                'location'       => $this->safeDecrypt($patient->location),

                'medicare_number' => $this->safeDecrypt($patient->medicare_number),
                'health_fund'     => $this->safeDecrypt($patient->health_fund),

                'is_deleted' => $patient->deleted_at ? true : false,
                'created_at' => $patient->created_at,
            ];
        });

            return response()->json([
                'success' => true,
                'count'   => $data->count(),
                'data'    => $data
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    function safeDecrypt($value)
    {
        if (empty($value)) {
            return null;
        }

        return decryptAES($value);
    }
}
