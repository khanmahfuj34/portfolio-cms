<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PortfolioContactMail extends Mailable
{
    use Queueable, SerializesModels;

    public readonly string $portfolioName;
    public readonly string $visitorName;
    public readonly string $visitorEmail;
    public readonly string $contactSubject;
    public readonly string $contactMessage;

    public function __construct(
        string $portfolioName,
        string $visitorName,
        string $visitorEmail,
        string $contactSubject,
        string $contactMessage,
    ) {
        $this->portfolioName = $this->sanitizeSingleLine($portfolioName);
        $this->visitorName = $this->sanitizeSingleLine($visitorName);
        $this->visitorEmail = $this->sanitizeSingleLine($visitorEmail);
        $this->contactSubject = $this->sanitizeSingleLine($contactSubject);
        $this->contactMessage = str_replace("\0", '', $contactMessage);
    }

    /**
     * Build the message envelope using the configured application sender and visitor Reply-To.
     */
    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address', 'hello@example.com');
        $fromName = $this->sanitizeSingleLine((string) config('mail.from.name', config('app.name', 'Portfolio CMS')));

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: [new Address($this->visitorEmail, $this->visitorName)],
            subject: "[{$this->portfolioName}] {$this->contactSubject}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.portfolio-contact',
            with: [
                'portfolioName' => $this->portfolioName,
                'visitorName' => $this->visitorName,
                'visitorEmail' => $this->visitorEmail,
                'contactSubject' => $this->contactSubject,
                'contactMessage' => $this->contactMessage,
            ],
        );
    }

    /**
     * Strip CR/LF and control characters from header strings as defense-in-depth.
     */
    private function sanitizeSingleLine(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $value));
    }
}
