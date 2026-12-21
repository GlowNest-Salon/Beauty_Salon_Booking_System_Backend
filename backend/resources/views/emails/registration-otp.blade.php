<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Beauty Salon - Email Verification</title>
    <!--[if mso]>
    <style type="text/css">
        body, table, td { font-family: Arial, Helvetica, sans-serif !important; }
    </style>
    <![endif]-->
</head>

<body style="
    margin: 0;
    padding: 0;
    background-color: #F5F1E8;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
    color: #493A32;
">

    <!-- Inbox Preheader Text (Hidden) -->
    <div style="display: none; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #F5F1E8;">
        Your Beauty Salon verification code is {{ $otp }}. Valid for 5 minutes.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #F5F1E8; padding: 40px 16px;">
        <tr>
            <td align="center">

                <!-- Main Card -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                    style="
                        max-width: 480px;
                        background-color: #FFFEFA;
                        border-radius: 24px;
                        border: 1px solid #E8DDCA;
                        overflow: hidden;
                    ">

                    <!-- Circular Logo Section -->
                    <tr>
                        <td align="center" style="padding: 40px 32px 28px;">
                            <img
                                src="{{ $message->embed(public_path('../../../public/images/beauty-salon-logo.png')) }}"
                                alt="Beauty Salon"
                                width="220"
                                height="220"
                                style="
                                    display: block;
                                    width: 220px;
                                    height: 220px;
                                    max-width: 100%;
                                    object-fit: cover;
                                    border-radius: 50%;
                                    border: 2px solid #E8D5B5;
                                "
                            >
                        </td>
                    </tr>

                    <!-- Subtle Divider -->
                    <tr>
                        <td style="padding: 0 40px;">
                            <div style="height: 1px; background-color: #EFE6D5; line-height: 1px; font-size: 1px;">&nbsp;</div>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td align="center" style="padding: 32px 40px 36px;">

                            <h1 style="
                                color: #493A32;
                                font-size: 22px;
                                font-weight: 700;
                                letter-spacing: -0.3px;
                                margin: 0 0 12px;
                            ">
                                Verify your email
                            </h1>

                            <p style="
                                color: #786B5E;
                                font-size: 15px;
                                line-height: 1.6;
                                margin: 0 0 28px;
                            ">
                                Hi <strong style="color: #493A32; font-weight: 600;">{{ $userName }}</strong>, welcome to Beauty Salon! Enter the code below to complete your registration.
                            </p>

                            <!-- OTP Code Box -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="
                                    background-color: #F1E9D9;
                                    border: 1px solid #E8D5B5;
                                    border-radius: 16px;
                                    margin: 0 0 24px;
                                ">
                                <tr>
                                    <td align="center" style="padding: 24px 16px;">
                                        <p style="
                                            color: #9A805C;
                                            font-size: 11px;
                                            font-weight: 700;
                                            text-transform: uppercase;
                                            letter-spacing: 2.5px;
                                            margin: 0 0 10px;
                                        ">
                                            Verification Code
                                        </p>
                                        <div style="
                                            color: #493A32;
                                            font-family: 'SF Mono', Menlo, Monaco, Consolas, 'Courier New', monospace;
                                            font-size: 34px;
                                            font-weight: 700;
                                            letter-spacing: 10px;
                                            padding-left: 10px;
                                            line-height: 1.2;
                                            margin: 0;
                                        ">
                                            {{ $otp }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Expiration Notice -->
                            <p style="
                                color: #786B5E;
                                font-size: 13px;
                                line-height: 1.5;
                                margin: 0 0 24px;
                            ">
                                This code expires in <strong style="color: #493A32; font-weight: 600;">5 minutes</strong>.
                            </p>

                            <!-- Security Note -->
                            <p style="
                                color: #A09586;
                                font-size: 12px;
                                line-height: 1.6;
                                margin: 0;
                            ">
                                Didn't request this email? You can safely ignore it.
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="
                            background-color: #FAF6EE;
                            border-top: 1px solid #EFE6D5;
                            padding: 24px 32px;
                        ">
                            <p style="
                                color: #493A32;
                                font-size: 13px;
                                font-weight: 700;
                                letter-spacing: 2px;
                                margin: 0 0 6px;
                            ">
                                BEAUTY SALON
                            </p>
                            <p style="
                                color: #A88B60;
                                font-size: 10px;
                                font-weight: 600;
                                letter-spacing: 2.5px;
                                margin: 0 0 14px;
                            ">
                                LOOK GOOD &bull; FEEL GREAT
                            </p>
                            <p style="
                                color: #A09586;
                                font-size: 11px;
                                margin: 0;
                            ">
                                &copy; {{ date('Y') }} Beauty Salon. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>