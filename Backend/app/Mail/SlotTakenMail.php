<?php

namespace App\Mail;

use App\Models\ManageRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when a parishioner's pending request was cancelled because another request
 * was booked for the same date and time. They can keep it cancelled from the email,
 * or pick a new time in the app.
 */
class SlotTakenMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ManageRequest $manageRequest,
        public string $serviceName,
        public string $when,
        public string $keepCancelledUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your requested time is no longer available - San Guillermo Parish',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.slot_taken',
            with: [
                'name' => trim((string) ($this->manageRequest->user?->first_name ?? '')) ?: 'Parishioner',
                'serviceName' => $this->serviceName,
                'when' => $this->when,
                'requestId' => $this->manageRequest->request_id,
                'keepCancelledUrl' => $this->keepCancelledUrl,
            ],
        );
    }
}
