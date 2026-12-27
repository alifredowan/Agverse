<?php

namespace App\Support;

use App\Mail\LeadReceivedMail;
use App\Mail\NewLeadMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the team about a new lead and confirms receipt to the sender.
 * Every channel is best effort: a mail or webhook failure is reported but never loses the lead.
 */
class LeadNotifier
{
    /** @param 'audit'|'message' $kind */
    public static function notify(Model $lead, string $kind, ?Mailable $reply = null): void
    {
        $team = config('cms.notify_email');

        self::attempt(fn () => $team && Mail::to($team)->send(new NewLeadMail($lead, $kind)));
        self::attempt(fn () => Mail::to($lead->email, $lead->full_name)->send($reply ?? new LeadReceivedMail($lead, $kind)));

        if ($url = config('cms.lead_webhook')) {
            self::attempt(fn () => Http::timeout(5)->post($url, ['type' => $kind, 'lead' => $lead->toArray()])->throw());
        }
    }

    /** Visitor text for a Markdown email: typed links and formatting stay plain text. */
    public static function plain(?string $text): string
    {
        return preg_replace('/([\\\\`*_{}\\[\\]()#+\\-!|~])/', '\\\\$1', (string) $text);
    }

    /** A collision-free public reference such as AGV-482913. */
    public static function reference(string $modelClass, string $column, callable $make): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = $make();
            if (! $modelClass::where($column, $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Could not allocate a unique lead reference.');
    }

    private static function attempt(callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
