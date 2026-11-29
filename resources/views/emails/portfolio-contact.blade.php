<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $contactSubject }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#f6f5f1;font-family:Arial,Helvetica,sans-serif;color:#1c1b18;line-height:1.6;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;margin:0 auto;background-color:#ffffff;border:1px solid #e4e1d8;border-radius:10px;overflow:hidden;">
        <tr>
            <td style="padding:20px 24px;background-color:#14130f;color:#f3f1ec;">
                <p style="margin:0;font-size:12px;letter-spacing:0.06em;text-transform:uppercase;color:#c5a059;">
                    New Portfolio Contact Message
                </p>
                <h1 style="margin:6px 0 0;font-size:20px;font-weight:600;color:#ffffff;">
                    {{ $portfolioName }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom:20px;background-color:#faf9f6;border:1px solid #ece9e1;border-radius:8px;">
                    <tr>
                        <td style="padding:14px 16px;font-size:13px;">
                            <p style="margin:0 0 6px;"><strong>From:</strong> {{ $visitorName }}</p>
                            <p style="margin:0 0 6px;"><strong>Reply-To Email:</strong> {{ $visitorEmail }}</p>
                            <p style="margin:0;"><strong>Subject:</strong> {{ $contactSubject }}</p>
                        </td>
                    </tr>
                </table>

                <p style="margin:0 0 8px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:#6b675d;">
                    Message
                </p>
                <div style="padding:16px;background-color:#ffffff;border:1px solid #e4e1d8;border-radius:8px;font-size:14px;color:#1c1b18;white-space:pre-wrap;">{{ $contactMessage }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 24px;border-top:1px solid #ece9e1;font-size:12px;color:#7a756b;">
                Sent via Portfolio CMS. Reply directly to respond to {{ $visitorName }}.
            </td>
        </tr>
    </table>
</body>
</html>
