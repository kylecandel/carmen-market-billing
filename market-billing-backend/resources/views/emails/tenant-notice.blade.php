<!DOCTYPE html>
<html>
<body style="margin: 0; padding: 24px; background: #f9fafb; font-family: Arial, sans-serif;">
  <div style="max-width: 520px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; border: 1px solid #e5e7eb;">
    <div style="background: #2d6a2d; padding: 16px 24px; color: white;">
      <strong style="font-size: 16px;">Carmen Public Market</strong><br>
      <span style="font-size: 12px; color: #bbf7d0;">Rental Billing System</span>
    </div>
    <div style="padding: 24px;">
      <p style="margin: 0 0 12px 0; color: #1f2937;">Hi {{ $tenantName }},</p>
      <h2 style="font-size: 18px; color: #1f2937; margin: 0 0 8px 0;">{{ $title }}</h2>
      <p style="font-size: 14px; color: #374151; line-height: 1.5; margin: 0 0 20px 0;">{{ $body }}</p>
      <a href="{{ $portalUrl }}" style="display: inline-block; background: #2d6a2d; color: white; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: bold;">Open Tenant Portal</a>
    </div>
    <div style="padding: 12px 24px; background: #f9fafb; font-size: 11px; color: #9ca3af;">
      This is an automated message from the Carmen Public Market Treasurer's Office. Please do not reply.
    </div>
  </div>
</body>
</html>