<x-mail::message>
# Thank you, {{ \App\Support\LeadNotifier::plain($lead->full_name) }}

@if ($kind === 'audit')
We have received your request for **{{ \App\Support\LeadNotifier::plain($lead->farm_name) }}**. Your reference number is **{{ $lead->reference_id }}**.

@if ($slot)
You asked for a discovery call on **{{ $slot->format('l j F Y') }} at {{ $slot->format('g:i A') }}** (Gulf Standard Time). A calendar invitation is attached. Our team will confirm the meeting link before the call.
@else
An AGverse agronomist will contact you within 2 business days to plan the next step.
@endif
@else
We have received your message and will reply within 2 business days. Your reference number is **{{ $lead->submission_id }}**.
@endif

If anything changes, just reply to this email.

Regards,<br>
The AGverse team
</x-mail::message>
