<?php

declare(strict_types=1);

namespace App\Support;

use App\Repository\EmailVerificationRepository;
use App\Repository\MailRequestRepository;

/** Envoie le lien qui prouve qu'une adresse appartient bien au compte. */
class EmailVerification
{
    public function __construct(
        private EmailVerificationRepository $verifications,
        private MailRequestRepository $requests,
        private Mailer $mailer
    ) {
    }

    /** @return bool false si trop de liens ont été demandés pour cette adresse */
    public function send(int $userId, string $email): bool
    {
        if (!$this->requests->allow('verification', $email)) {
            return false;
        }
        $link = $this->mailer->url('/email/verify/' . $this->verifications->create($userId, $email));
        $this->mailer->send($email, 'press-it : confirmez votre adresse', "Lien valable 24 heures : {$link}");

        return true;
    }
}
