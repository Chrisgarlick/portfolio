Hi{{ filled($lead->first_name) ? ' '.$lead->first_name : '' }},

Here's {{ $resourceTitle }}, as you asked.

Download the PDF: {{ $url }}

The link works for 7 days. After that, ask for it again on chrisgarlick.com.
@if ($formatsUrl)
Other formats: {{ $formatsUrl }}
@endif

One question while I have you. What are you working on right now? Reply and tell me in a line or two. I read every reply myself.

Chris Garlick
chrisgarlick.com

--
You're getting this because you asked for this guide on chrisgarlick.com.
Unsubscribe: {{ $unsubscribeUrl }}
Privacy policy: https://chrisgarlick.com/privacy
