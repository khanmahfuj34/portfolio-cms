<?php

namespace App\Services;

use App\Mail\PortfolioContactMail;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PortfolioContactService
{
    /**
     * Resolve the recipient email server-side from portfolio profile email first,
     * falling back to an active owner's account email.
     */
    public function resolveRecipient(Portfolio $portfolio): ?string
    {
        $portfolio->loadMissing([
            'profile:id,portfolio_id,email',
            'user:id,email,is_active',
        ]);

        $profileEmail = trim((string) ($portfolio->profile?->email ?? ''));
        if ($this->isValidSafeEmail($profileEmail)) {
            return $profileEmail;
        }

        $owner = $portfolio->user;
        if ($owner instanceof User && $owner->isActive()) {
            $ownerEmail = trim((string) $owner->email);
            if ($this->isValidSafeEmail($ownerEmail)) {
                return $ownerEmail;
            }
        }

        return null;
    }

    /**
     * Verify whether a portfolio is currently published and open for public contact.
     */
    public function isPublished(Portfolio $portfolio): bool
    {
        return $portfolio->status === 'published'
            && $portfolio->published_at !== null
            && $portfolio->published_at <= now();
    }

    /**
     * Deliver a validated visitor contact message to the resolved portfolio recipient.
     *
     * @param  array{name: string, email: string, subject: string, message: string}  $data
     *
     * @throws InvalidArgumentException When the portfolio is unpublished or lacks a valid recipient.
     * @throws RuntimeException When outbound mail transport fails.
     */
    public function send(Portfolio $portfolio, array $data): void
    {
        if (! $this->isPublished($portfolio)) {
            throw new InvalidArgumentException('This portfolio is not accepting messages.');
        }

        $recipient = $this->resolveRecipient($portfolio);
        if ($recipient === null) {
            throw new InvalidArgumentException('This portfolio is not currently able to receive messages.');
        }

        $mailable = new PortfolioContactMail(
            portfolioName: (string) $portfolio->name,
            visitorName: (string) $data['name'],
            visitorEmail: (string) $data['email'],
            contactSubject: (string) $data['subject'],
            contactMessage: (string) $data['message'],
        );

        try {
            Mail::to($recipient)->send($mailable);
        } catch (Throwable $exception) {
            Log::warning('Portfolio contact email delivery failed.', [
                'portfolio_id' => $portfolio->id,
                'error' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                'Unable to send your message right now. Please try again later.',
                0,
                $exception
            );
        }
    }

    private function isValidSafeEmail(string $email): bool
    {
        return $email !== ''
            && ! preg_match('/[\r\n\x00]/', $email)
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
