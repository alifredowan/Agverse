<?php

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Confirmation sent to the farm owner, with a calendar invite when a call slot was booked. */
class LeadReceivedMail extends Mailable
{
    /** @param 'audit'|'message' $kind */
    public function __construct(public Model $lead, public string $kind) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'audit'
            ? 'Your AGverse request '.$this->lead->reference_id.' is confirmed'
            : 'We received your message — AGverse');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.lead-received', with: ['slot' => $this->slot()]);
    }

    public function attachments(): array
    {
        $slot = $this->slot();
        if (! $slot) {
            return [];
        }

        return [Attachment::fromData(fn () => $this->ics($slot), 'agverse-discovery-call.ics')->withMime('text/calendar; charset=utf-8; method=PUBLISH')];
    }

    /** The booked call start time, or null when no slot was chosen. */
    public function slot(): ?CarbonImmutable
    {
        if ($this->kind !== 'audit' || ! $this->lead->preferred_date || ! $this->lead->preferred_time) {
            return null;
        }
        $date = CarbonImmutable::parse($this->lead->preferred_date)->format('Y-m-d');

        return CarbonImmutable::createFromFormat('Y-m-d h:i A', $date.' '.$this->lead->preferred_time, config('cms.booking_timezone')) ?: null;
    }

    private function ics(CarbonImmutable $start): string
    {
        $utc = fn (CarbonImmutable $t) => $t->utc()->format('Ymd\THis\Z');
        $escape = fn (string $text) => addcslashes(str_replace(["\r\n", "\n"], '\n', $text), ',;\\');
        $end = $start->addMinutes(config('cms.booking_minutes'));

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AGverse//Discovery Call//EN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$this->lead->reference_id.'@agverse',
            'DTSTAMP:'.$utc(CarbonImmutable::now()),
            'DTSTART:'.$utc($start),
            'DTEND:'.$utc($end),
            'SUMMARY:'.$escape('AGverse discovery call ('.$this->lead->reference_id.')'),
            'DESCRIPTION:'.$escape('Discovery call about '.$this->lead->farm_name.'. Our team will confirm the meeting link before the call.'),
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);
    }
}
