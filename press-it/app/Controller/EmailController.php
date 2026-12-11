<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\EmailVerificationRepository;
use App\Repository\UserRepository;
use App\Support\EmailVerification;
use App\Support\Web;

/** Confirmation d'une adresse e-mail et renvoi du lien. */
class EmailController extends Controller
{
    public function __construct(
        Web $web,
        private UserRepository $users,
        private EmailVerificationRepository $verifications,
        private EmailVerification $verification
    ) {
        parent::__construct($web);
    }

    public function verify(string $token): void
    {
        $request = $this->verifications->findByToken($token);
        if ($request === null) {
            $this->render('auth/link_invalid', ['retry' => 'profile', 'retry_label' => 'Demander un nouveau lien'], 410);

            return;
        }

        $userId = (int) $request['user_id'];
        $back = $this->web->auth->user() === null ? '/login' : '/profile';
        $this->verifications->delete($userId);
        // L'adresse a pu être prise par un autre compte entre l'envoi et le clic.
        $owner = $this->users->findByEmail($request['email']);
        if ($owner !== null && (int) $owner['id'] !== $userId) {
            $this->redirect($back, null, 'Cette adresse est déjà utilisée par un autre compte.');

            return;
        }

        $this->users->confirmEmail($userId, $request['email']);
        $this->web->audit->record($userId, 'adresse e-mail vérifiée', 'compte', $userId);
        $this->redirect($back, 'Adresse e-mail confirmée.');
    }

    public function resend(): void
    {
        $user = (array) $this->web->auth->user();
        $email = $this->verifications->pendingEmail((int) $user['id'])
            ?? ($user['email_verified_at'] === null ? (string) $user['email'] : null);
        if ($email === null) {
            $this->redirect('/profile', 'Votre adresse est déjà vérifiée.');

            return;
        }
        if (!$this->verification->send((int) $user['id'], $email)) {
            $this->redirect('/profile', null, 'Trop de demandes. Réessayez dans 15 minutes.');

            return;
        }
        $this->redirect('/profile', "Un nouveau lien a été envoyé à {$email}.");
    }
}
