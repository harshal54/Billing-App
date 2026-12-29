<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminTwoFactorCodeMail;
use App\Mail\ForgotPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Models\Verification;
use App\Traits\Common_trait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    use  Common_trait;

    public function loginAuth(Request $req)
    {
        $req->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = $req->input('email');
        $password = $req->input('password');

        $user = User::where('email', $email)->where('role', 1)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return back()->with('flash-error', 'Invalid credentials')->withInput();
        }

        if (config('app.enable_2fa')) {

            $otp = rand(100000, 999999);

            Verification::where('value', $email)->delete(); // CLEAR OLD OTP

            $verification = new Verification();
            $verification->otp = $otp;
            $verification->type = 1;
            $verification->otp_type = 3;
            $verification->value = $email;
            $verification->expires_at = now()->addMinutes(OTP_EXPIRY_MINUTES);
            $verification->save();

            $this->sendEmail($email, new AdminTwoFactorCodeMail($otp, $user->first_name));

            // Save session so we know who is verifying
            session([
                'admin_2fa_email'   => $email,
            ]);

            return redirect()->route('admin.otpForm')->with('flash-success', 'OTP sent to your email.');
        }
        Auth::guard('admin')->login($user);
        return redirect()->route('admin.dashboard');
    }

    public function otpForm()
    {
        if (!session('admin_2fa_email')) {
            return redirect()->route('admin.loginAuth');
        }
        return view('admin.auth.otp_verify');
    }

    public function verifyOtp(Request $req)
    {
        $otp = is_array($req->otp) ? implode('', $req->otp) : $req->otp;

        // Validate OTP
        $req->merge(['otp_combined' => $otp]); // merge into request for validation
        $req->validate([
            'otp_combined' => 'required|digits:6',
        ], [
            'otp_combined.required' => 'Verification code is required.',
            'otp_combined.digits' => 'Verification code must be 6 digits.',
        ]);


        $verification = Verification::where('value', session('admin_2fa_email'))
            ->where('otp_type', 3) // FOR 2FA
            ->first();


        if (!$verification) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please login again.'
            ], 400);
        }

        if ($verification->otp !== $otp) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid OTP entered.'
            ], 400);
        }


        if (now()->greaterThan($verification->expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Your OTP has expired. Please request a new one.'
            ], 400);
        }

        // OTP verified successfully
        $verification->delete();
        $user = User::where('email', session('admin_2fa_email'))->first();
        session()->forget('admin_2fa_email');

        if ($user) {
            Auth::guard('admin')->loginUsingId($user->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'redirect_url' => route('admin.dashboard')
        ]);
    }

    public function resendOtp(Request $request)
    {
        if (!session('admin_2fa_email')) {
            return redirect()->route('admin.loginAuth');
        }

        $email = session('admin_2fa_email');

        if (!$email) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please login again.'
            ], 400);
        }

        $user = User::where('email', $email)->where('role', 1)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 400);
        }

        Verification::where('value', $email)->delete(); // DELETE OLD OTP

        $otp = rand(100000, 999999);

        $verification = new Verification();
        $verification->otp = $otp;
        $verification->type = 1;
        $verification->otp_type = 3;
        $verification->value = $email;
        $verification->expires_at = now()->addMinutes(OTP_EXPIRY_MINUTES);
        $verification->save();

        try {
            $this->sendEmail($email, new AdminTwoFactorCodeMail($otp, $user->first_name));

            return response()->json([
                'success' => true,
                'message' => 'New OTP sent successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send OTP. Please try again later.'
            ], 500);
        }
    }

    public function logout()
    {
        Auth::guard('admin')->logout();
        return redirect()->route('admin.login');
    }

    public function sendResetToken(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Email not found']);
        }

        $token = bin2hex(random_bytes(16));
        $createdAt = Carbon::now();

        // Save token
        PasswordResetToken::updateOrCreate(
            ['email' => $request->email],
            ['token' => $token, 'created_at' => $createdAt]
        );

        // Send email
        $resetLink = url('/admin/password/reset/' . $token);

        // MAIL CODE
        $this->sendEmail($request->email, new ForgotPasswordMail($resetLink, $user->first_name));

        return back()->with('flash-success', 'Password reset link sent to your email.');
    }

    public function showResetForm($token)
    {
        $tokenData = PasswordResetToken::where('token', $token)->first();
        if (!$tokenData || Carbon::parse($tokenData->created_at)->addMinutes(15)->isPast()) {
            return redirect()->route('admin.forgotPassword')->with('flash-error', 'Invalid token or the token has expired');
        }

        return view('admin.auth.reset-password', ['token' => $token]);
    }

    // Handle password update
    public function resetPassword(Request $request)
    {
        $request->validate([
            'new_password' => 'required|confirmed|min:6|max:15',
        ]);

        $tokenData = PasswordResetToken::where('token', $request->token)->first();

        if (!$tokenData || Carbon::parse($tokenData->created_at)->addMinutes(15)->isPast()) {
            return redirect()->route('admin.forgotPassword')
                ->with('flash-error', 'Invalid or expired token');
        }

        $user = User::where('email', $tokenData->email)->first();

        if (!$user) {
            return redirect()->route('admin.forgotPassword')
                ->with('flash-error', 'User not found');
        }

        $user->password = Hash::make($request->new_password);

        if ($user->save()) {
            $tokenData->delete();
            return redirect()->route('admin.login')
                ->with('flash-success', 'Password reset successfully');
        }

        return redirect()->route('admin.forgotPassword')
            ->with('flash-error', 'Something went wrong');
    }
}
