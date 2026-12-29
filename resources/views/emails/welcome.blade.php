<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ config('app.name') }}</title>
</head>

<body style="margin:0; padding:0; background:#eee; font-family: Roboto, sans-serif;">

 <table
 style="width:100%; border-collapse:collapse; font-family: 'Roboto', sans-serif; font-size: 14px;">
                        <tr>
                            <td style="background:#232650; color: #fff; text-align:center; padding:20px 0;">
                                <a href="{{ url('/') }}" style="display: inline-block;">
                                <img src="{{ asset('assets/images/logo.png') }}" alt="logo" style="width: 70px;"
                                    width="70px">
                                </a>
                            </td>
                        </tr>

    <!-- Body -->
    <tr>
        <td style="padding:25px; color:#000;">
            <p>Hello,</p>

            <p>Welcome to <strong>{{ config('app.name') }}</strong>!</p>

            <p>
                We’re excited to have you on board and are pleased to offer you a
                <strong>free trial</strong> so you can explore the key features of our platform.
            </p>

            <p><strong>During your free trial, you’ll enjoy:</strong></p>

            <ul>
                <li>30 bills for 1 month</li>
                <li>Streamlined billing process from service to payment</li>
                <li>Suggested commonly billed item numbers</li>
                <li>Easy browsing of categories and items</li>
                <li>Access to your favorites list</li>
            </ul>

            <p>
                Your free trial is valid for <strong>30 days from your first login</strong>.
            </p>

            <p>
                If you have any questions or need assistance, feel free to reach out—we’re always happy to help.
            </p>

            <p>Looking forward to supporting your journey with us!</p>

            <p><strong>{{ config('app.name') }} Team</strong></p>
        </td>
    </tr>

    <!-- Footer -->
    <tr>
        <td style="background:#f5f5f5; padding:20px; text-align:center; font-size:12px; color:#777;">

            <p style="margin:0 0 10px;">
                Need help? Contact us at
                <a href="mailto:support@bossbill.com.au" style="color:#3cbf5f; text-decoration:none;">
                    support@bossbill.com.au
                </a>
            </p>

            <p style="margin:0 0 10px;">
                © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
            </p>

            <p style="margin:0;">
                <a href="{{ url('/privacy-policy') }}" style="color:#999; text-decoration:none; margin:0 5px;">Privacy Policy</a> |
                <a href="{{ url('/terms&condition') }}" style="color:#999; text-decoration:none; margin:0 5px;">Terms of Service</a>
            </p>

        </td>
    </tr>

</table>

</body>
</html>
