<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Beauty Salon - Password Reset</title>
</head>

<body
    style="
    margin: 0;
    padding: 0;
    background-color: #f8f6f2;
    font-family: Arial, Helvetica, sans-serif;
">

    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8f6f2; padding: 40px 15px;">

        <tr>
            <td align="center">

                <table width="100%" cellpadding="0" cellspacing="0"
                    style="
                        max-width: 500px;
                        background-color: #ffffff;
                        border: 1px solid #222222;
                        border-radius: 16px;
                        overflow: hidden;
                    ">

                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 30px 20px 15px;">

                            <img src="{{ $message->embed(public_path('images/beauty-salon-logo.png')) }}"
                                alt="My Beauty Salon Logo" width="85" height="85"
                                style="
        display: block;
        width: 85px;
        height: 85px;
        border-radius: 50%;
        border: 2px solid #000000;
        object-fit: cover;
    ">

                            <h2
                                style="
                                margin: 15px 0 5px;
                                color: #111111;
                                font-size: 23px;
                            ">
                                My Beauty Salon
                            </h2>

                            <p
                                style="
                                margin: 0;
                                color: #888888;
                                font-size: 13px;
                            ">
                                Password Reset Verification
                            </p>

                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding: 0 30px;">
                            <hr
                                style="
                                border: none;
                                border-top: 1px solid #e5e5e5;
                            ">
                        </td>
                    </tr>

                    <!-- Email Content -->
                    <tr>
                        <td
                            style="
                            padding: 25px 30px;
                            color: #333333;
                            font-size: 15px;
                            line-height: 1.7;
                        ">

                            <h2
                                style="
                                margin-top: 0;
                                color: #111111;
                                font-size: 21px;
                            ">
                                Password Reset Request
                            </h2>

                            <p>Hello,</p>

                            <p>
                                We received a request to reset your
                                My Beauty Salon account password.
                            </p>

                            <p>
                                Please use the verification code below
                                to verify your identity:
                            </p>

                            <!-- OTP Box -->
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center"
                                        style="
                                        padding: 20px;
                                        background-color: #f8f6f2;
                                        border: 1px dashed #222222;
                                        border-radius: 10px;
                                    ">

                                        <h1
                                            style="
                                            margin: 0;
                                            color: #111111;
                                            font-size: 34px;
                                            letter-spacing: 10px;
                                        ">
                                            {{ $otp }}
                                        </h1>

                                    </td>
                                </tr>
                            </table>

                            <p
                                style="
                                margin-top: 20px;
                                color: #666666;
                                font-size: 13px;
                                text-align: center;
                            ">
                                This verification code expires in
                                <strong>5 minutes</strong>.
                            </p>

                            <p>
                                If you did not request a password reset,
                                please ignore this email. Your account
                                will remain secure.
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center"
                            style="
                            padding: 20px;
                            background-color: #f8f6f2;
                            border-top: 1px solid #eeeeee;
                        ">

                            <p
                                style="
                                margin: 0;
                                color: #777777;
                                font-size: 12px;
                            ">
                                &copy; {{ date('Y') }} My Beauty Salon.
                                All rights reserved.
                            </p>

                            <p
                                style="
                                margin: 5px 0 0;
                                color: #999999;
                                font-size: 11px;
                            ">
                                This is an automated email.
                                Please do not reply.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>

</html>
