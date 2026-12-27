<x-mail::message>
# Your savings estimate

Hello {{ \App\Support\LeadNotifier::plain($name) }}, here are the figures from the AGverse calculator.

<x-mail::table>
| | |
|:--|--:|
| Farm area | {{ $report['hectares'] }} ha |
| Crop | {{ \App\Support\LeadNotifier::plain($report['crop']) }} |
| Current water bill | AED {{ number_format($report['waterCost']) }} / year |
| **Water savings** | **AED {{ number_format($report['waterSaved']) }} / year** |
| **Labor hours automated** | **{{ number_format($report['laborHours']) }} hours** |
| **Projected yield uplift** | **{{ $report['yieldGain'] }}%** |
| **Estimated payback** | **{{ $report['paybackMonths'] }} months** |
</x-mail::table>

These are estimates based on the values you entered, not a quote. A Tech Audit gives you figures measured on your own farm.

<x-mail::button :url="url('/#contact')">
Request a Tech Audit
</x-mail::button>

The AGverse team
</x-mail::message>
