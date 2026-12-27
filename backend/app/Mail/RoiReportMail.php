<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The savings estimate a visitor asked to have emailed from the ROI calculator. */
class RoiReportMail extends Mailable
{
    public function __construct(public string $name, public array $report) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your AGverse savings estimate');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.roi-report');
    }
}
