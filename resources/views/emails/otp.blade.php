<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link
        href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap"
        rel="stylesheet">
    <title>{{ config('app.name') }}</title>

</head>
<style>
    a {
        color: #060c08;
    }
</style>

<body style="margin:0px; padding:0px; background: #eee;">
    <table style="max-width: 100%; background: #232650;" class="deviceWidth" width="660" cellspacing="0" cellpadding="0"
        border="0" align="center">
        <tbody>
            <tr>
                <td style="padding:0px;" bgcolor="#ffffff">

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
                        <tr>
                            <td
                                style="text-align:left; padding:20px 20px; word-break: break-word; color: #000000; font-size: 14px; ">

                                <p style="line-height: 28px;margin: 0 0 20px 0;color: #000000;">
                                    Welcome to <strong>{{ config('app.name') }}</strong>
                                </p>

                                <p style="line-height: 28px;margin: 0 0 20px 0;color: #000000;">
                                    Hello,
                                    {{-- <strong> ##Name##,</strong> --}}
                                </p>
                                <p>Thank you for choosing {{ config('app.name') }}. Use the following OTP to complete
                                    your
                                    registration procedures. OTP is valid for 10 minutes.</p>
                                <br>
                                <p style="margin-bottom: 20px;text-align: center;">
                                    <a href="javascript:void(0)"
                                        style="background: #d5868d; padding: 10px 20px; color: #fff; font-size: 14px; font-weight: bold; text-decoration: none; ">{{ $otp }}</a>
                                </p>
                                <br>

                                <p style="margin: 0">We look forward to meeting you.</p>
                                <p style="line-height: 28px;margin: 0 0 20px 0;">
                                    <strong>{{ config('app.name') }} App</strong><br />
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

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
        </tbody>
    </table>
</body>

</html>
