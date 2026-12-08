{{-- The guide someone asked for. App\Mail\ResourceDelivery. --}}
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;max-width:560px;margin:0 auto;color:#151513">
    <p style="font-size:16px;line-height:1.6">Hi{{ filled($lead->first_name) ? ' '.$lead->first_name : '' }},</p>
    <p style="font-size:16px;line-height:1.6">Here's {{ $resourceTitle }}, as you asked.</p>
    <p style="margin:24px 0">
        <a href="{{ $url }}" style="display:inline-block;background:#1F5C45;color:#ffffff;padding:12px 20px;border-radius:3px;text-decoration:none;font-size:15px;font-weight:600">Download the PDF</a>
    </p>
    <p style="font-size:14px;color:#4b4b47;line-height:1.6">The link works for 7 days. After that, ask for it again on chrisgarlick.com.@if ($formatsUrl) You can also <a href="{{ $formatsUrl }}" style="color:#1F5C45">pick another format</a>.@endif</p>
    <p style="font-size:16px;line-height:1.6;margin-top:28px">One question while I have you. <strong>What are you working on right now?</strong> Reply and tell me in a line or two. I read every reply myself.</p>
    <p style="font-size:16px;line-height:1.6">Chris Garlick<br><a href="https://chrisgarlick.com" style="color:#1F5C45">chrisgarlick.com</a></p>
    <hr style="border:none;border-top:1px solid #e5e2da;margin:28px 0 16px">
    <p style="font-size:13px;color:#4b4b47;line-height:1.6">You're getting this because you asked for this guide on chrisgarlick.com. Don't want any more emails from me? <a href="{{ $unsubscribeUrl }}" style="color:#4b4b47">Unsubscribe</a>. <a href="https://chrisgarlick.com/privacy" style="color:#4b4b47">Privacy policy</a>.</p>
</div>
