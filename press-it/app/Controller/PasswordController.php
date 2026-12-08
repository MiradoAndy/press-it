<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use App\Support\Mailer;
use App\Support\Validator;
use App\Support\Web;
use App\Utils\Config;

/** Mot de passe oublié : lien à usage unique envoyé par e-mail. */
class PasswordController extends Controller
{
    public function __construct(Web $web, private UserRepository $users, private Mailer $mailer, private Config $config)
    {
        parent::__construct($web);
    }

    public function showForgot(): void
    {
        $this->render('auth/forgot');
    }

    public function sendLink(): void
    {
        $email = mb_strtolower((new Validator($this->input()))->value('email'));
        $user = $this->users->findByEmail($email);
        if ($user !== null && $user['status'] === 'active') {
            $link = rtrim((string) $this->config->get('app.public_url', 'http://localhost:8000'), '/')
                . '/password/reset/' . $this->users->createResetToken((int) $user['id']);
            $this->mailer->send($email, 'press-it : nouveau mot de passe', "Lien valable 1 heure : {$link}");
        }
        // Réponse identique que le compte existe ou non.
        $this->redirect('/login', 'Si ce compte existe, un lien vient de lui être envoyé.');
    }

    public function showReset(string $token): void
    {
        $this->requireUserId($token);
        $this->render('auth/reset', ['token' => $token]);
    }

    public function reset(string $token): void
    {
        $userId = $this->requireUserId($token);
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

    private function requireUserId(string $token): int
    {
        $userId = $this->users->userIdForResetToken($token);
        if ($userId === null) {
            $this->web->abort(404);
        }

        return (int) $userId;
    }
}
