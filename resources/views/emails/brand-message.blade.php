<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#FFF8E7;font-family:Arial,Helvetica,sans-serif;color:#14241B;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
    <div style="background:#14503A;padding:24px;text-align:center;">
      <h1 style="margin:0;color:#E3B04B;font-size:22px;">Cinnamon Trust</h1>
    </div>
    <div style="padding:28px;">
      @if ($toSeller)
        <p>Hello {{ $brand->user?->name }},</p>
        <p>The Cinnamon Trust team sent you a message about <strong>{{ $brand->name }}</strong>:</p>
      @else
        <p>{{ $brand->user?->name }} replied about <strong>{{ $brand->name }}</strong>:</p>
      @endif
      <p style="background:#F4EBD3;padding:14px 18px;border-radius:12px;white-space:pre-line;">{{ $body }}</p>
      <p style="text-align:center;margin:28px 0;">
        <a href="{{ $actionUrl }}" style="background:#14503A;color:#ffffff;text-decoration:none;padding:12px 26px;border-radius:999px;font-weight:bold;">{{ $toSeller ? 'Open and reply' : 'Open application' }}</a>
      </p>
      <p style="color:#666;font-size:13px;">Cinnamon Trust, 31/3 Jayasinha Mawatha, Beruwala &middot; 077 272 8738</p>
    </div>
  </div>
</body>
</html>