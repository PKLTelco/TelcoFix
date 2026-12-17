<!doctype html>
<html lang="en">
<body style="margin:0;background:#F4F6F8;font-family:Arial,Helvetica,sans-serif;color:#1B2430">
<div style="max-width:560px;margin:0 auto;padding:24px">
    <div style="background:{{ \App\Support\Theme::color('navbar') }};color:#ffffff;padding:16px 20px;border-radius:10px 10px 0 0;font-size:18px;font-weight:bold">{{ config('app.name') }}</div>
    <div style="background:#ffffff;padding:20px;border:1px solid #DDE3EA;border-top:0;border-radius:0 0 10px 10px">
        <h2 style="margin:0 0 12px;font-size:18px">{{ $heading }}</h2>
        @foreach ($lines as $line)
            <p style="margin:0 0 8px;line-height:1.5">{{ $line }}</p>
        @endforeach
        @if ($quote)
            <blockquote style="margin:12px 0;padding:10px 14px;background:#F4F6F8;border-left:4px solid {{ \App\Support\Theme::color('primary') }};line-height:1.5">{!! nl2br(e($quote)) !!}</blockquote>
        @endif
        @if ($url)
            <p style="margin:18px 0 0"><a href="{{ $url }}" style="background:{{ \App\Support\Theme::color('primary') }};color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:8px;display:inline-block;font-weight:bold">{{ $buttonText }}</a></p>
        @endif
    </div>
    <p style="color:#5B6675;font-size:12px;margin:12px 0 0">This is an automatic message from {{ config('app.name') }}.</p>
</div>
</body>
</html>
