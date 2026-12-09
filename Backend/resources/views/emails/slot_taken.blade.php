<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Your requested time is no longer available</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
  <tr>
    <td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;">
        <tr>
          <td style="padding:20px 24px;border-bottom:1px solid #e2e8f0;">
            <p style="margin:0;font-size:13px;color:#2563eb;font-weight:bold;">San Guillermo de Maleval Parish</p>
          </td>
        </tr>
        <tr>
          <td style="padding:24px;">
            <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:#0f172a;">Your requested time is no longer available</h1>
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#334155;">
              Hi {{ $name }}, your <strong>{{ $serviceName }}</strong> request (#{{ $requestId }}) for
              <strong>{{ $when }}</strong> was cancelled because that date and time was booked by another request.
            </p>

            <p style="margin:0 0 8px;font-size:15px;font-weight:bold;color:#0f172a;">Please choose what you want to do:</p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 12px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;">
              <tr>
                <td style="padding:14px 16px;font-size:14px;line-height:1.6;color:#1e3a8a;">
                  <strong>Pick a new date and time</strong><br>
                  Open the <strong>San Guillermo Parish</strong> app, go to <strong>My Requests</strong>, and tap
                  <strong>Pick a new time</strong> on this request. Your form details stay the same, and the request goes
                  back to the parish for approval.
                </td>
              </tr>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
              <tr>
                <td style="padding:14px 16px;font-size:14px;line-height:1.6;color:#334155;">
                  <strong>Keep it cancelled</strong><br>
                  If you no longer need this service, you can confirm it here:
                  <br><br>
                  <a href="{{ $keepCancelledUrl }}" style="display:inline-block;background:#ffffff;border:1px solid #94a3b8;border-radius:8px;padding:10px 16px;font-size:14px;font-weight:bold;color:#0f172a;text-decoration:none;">Keep it cancelled</a>
                </td>
              </tr>
            </table>

            <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
              The "Keep it cancelled" link works for 7 days. If you have questions, please visit or call the parish office.
            </p>
          </td>
        </tr>
        <tr>
          <td style="padding:16px 24px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;">
            San Guillermo de Maleval Parish &middot; Iponan, Cagayan de Oro City<br>
            This is an automatic message. Please do not reply to this email.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
