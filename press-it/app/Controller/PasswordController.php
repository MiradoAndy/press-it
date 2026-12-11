<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\MailRequestRepository;
use App\Repository\UserRepository;
use App\Support\Mailer;
use App\Support\Validator;
use App\Support\Web;

/** Mot de passe oublié : lien à usage unique envoyé par e-mail. */
class PasswordController extends Controller
{
    public function __construct(
        Web $web,
        private UserRepository $users,
        private MailRequestRepository $requests,
        private Mailer $mailer
    ) {
        parent::__construct($web);
    }

    public function showForgot(): void
    {
        $this->render('auth/forgot');
    }

    public function sendLink(): void
    {
        $email = mb_strtolower((new Validator($this->input()))->value('email'));
        // La limite compte toutes les adresses, connues ou non : elle ne révèle rien.
        if (!$this->requests->allow('reset', $email)) {
            $this->render('auth/forgot', ['error' => 'Trop de demandes pour cette adresse. Réessayez dans 15 minutes.'], 429);

            return;
        }
        $user = $this->users->findByEmail($email);
        if ($user !== null && $user['status'] === 'active') {
            $link = $this->mailer->url('/password/reset/' . $this->users->createResetToken((int) $user['id']));
            $this->mailer->send($email, 'press-it : nouveau mot de passe', "Lien valable 1 heure : {$link}");
        }
        // Réponse identique que le compte existe ou non.
        $this->redirect('/login', 'Si ce compte existe, un lien vient de lui être envoyé.');
    }

    public function showReset(string $token): void
    {
        if ($this->users->userIdForResetToken($token) === null) {
            $this->showInvalidLink();

            return;
        }
        $this->render('auth/reset', ['token' => $token]);
    }

    public function reset(string $token): void
    {
        $userId = $this->users->userIdForResetToken($token);
        if ($userId === null) {
            $this->showInvalidLink();

            return;
        }
        $input = new Validator($this->input());
        $password = $input->newPassword('password');
        if (!$input->passes()) {
            $this->render('auth/reset', ['token' => $token, 'errors' => $input->errors()], 422);

            return;
        }

        $this->users->updatePassword($userId, $password);
        $this->users->consumeResetTokens($userId);
        $this->web->audit->record($userId, 'réinitialisation du mot de passe', 'compte', $userId);
        $this->redirect('/login', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }

    private function showInvalidLink(): void
    {
        $this->render('auth/link_invalid', ['retry' => 'password/forgot', 'retry_label' => 'Demander un nouveau lien'], 410);
    }
}
