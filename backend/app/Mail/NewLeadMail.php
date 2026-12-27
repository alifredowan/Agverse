<?php

namespace App\Mail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent to the AGverse team when an audit request or contact message arrives. */
class NewLeadMail extends Mailable
{
    /** @param 'audit'|'message' $kind */
    public function __construct(public Model $lead, public string $kind) {}

    public function envelope(): Envelope
    {
        $subject = $this->kind === 'audit'
            ? 'New audit request '.$this->lead->reference_id.' — '.$this->lead->farm_name
            : 'New message from '.$this->lead->full_name;

        return new Envelope(subject: $subject, replyTo: [new Address($this->lead->email, $this->lead->full_name)]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-lead');
    }
}
