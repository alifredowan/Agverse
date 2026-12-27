<x-mail::message>
@if ($kind === 'audit')
# New audit request

**{{ \App\Support\LeadNotifier::plain($lead->full_name) }}** from **{{ \App\Support\LeadNotifier::plain($lead->farm_name) }}** asked for {{ \App\Support\LeadNotifier::plain($lead->interest) }}.

<x-mail::table>
| | |
|:--|:--|
| Reference | {{ $lead->reference_id }} |
| Email | {{ \App\Support\LeadNotifier::plain($lead->email) }} |
| Phone / WhatsApp | {{ \App\Support\LeadNotifier::plain($lead->phone) }} |
| Location | {{ \App\Support\LeadNotifier::plain($lead->location) }} |
| Farm size | {{ \App\Support\LeadNotifier::plain($lead->farm_size) }} |
@if ($lead->preferred_date)
| Requested call | {{ \Illuminate\Support\Carbon::parse($lead->preferred_date)->format('D j M Y') }} at {{ $lead->preferred_time }} (Gulf Standard Time) |
@endif
</x-mail::table>
@else
# New contact message

**{{ \App\Support\LeadNotifier::plain($lead->full_name) }}**{{ $lead->company ? ' ('.\App\Support\LeadNotifier::plain($lead->company).')' : '' }} wrote about {{ \App\Support\LeadNotifier::plain($lead->interest) }}.

<x-mail::table>
| | |
|:--|:--|
| Reference | {{ $lead->submission_id }} |
| Email | {{ \App\Support\LeadNotifier::plain($lead->email) }} |
| Phone | {{ \App\Support\LeadNotifier::plain($lead->phone) ?: '—' }} |
</x-mail::table>
@endif

@php($note = $kind === 'audit' ? $lead->notes : $lead->message)
@if ($note)
<x-mail::panel>
{{ \App\Support\LeadNotifier::plain($note) }}
</x-mail::panel>
@endif

<x-mail::button :url="url('/admin/media')">
Open in admin
</x-mail::button>

Reply to this email to answer {{ \App\Support\LeadNotifier::plain($lead->full_name) }} directly.
</x-mail::message>
