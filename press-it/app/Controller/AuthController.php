<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\LoginAttemptRepository;
use App\Repository\UserRepository;
use App\Support\Validator;
use App\Support\Web;

/** Inscription, connexion et déconnexion. */
class AuthController extends Controller
{
    public function __construct(Web $web, private UserRepository $users, private LoginAttemptRepository $attempts)
    {
        parent::__construct($web);
    }

    public function showLogin(): void
    {
        $this->render('auth/login');
    }

    public function login(): void
    {
        $input = new Validator($this->input());
        $email = mb_strtolower($input->value('email'));
        $ip = (string) $this->web->app->request()->ip;
        // Même réponse que le compte existe ou non, et mot de passe non vérifié pendant le blocage.
        if ($this->attempts->isBlocked($email, $ip)) {
            $error = "Trop d'essais. Réessayez dans 15 minutes.";
            $this->render('auth/login', ['error' => $error, 'old' => ['email' => $email]], 429);

            return;
        }
        $user = $this->users->findByEmail($email);

        $error = null;
        if ($user === null || !password_verify($input->value('password'), $user['password_hash'])) {
            $this->attempts->recordFailure($email, $ip);
            $error = 'E-mail ou mot de passe incorrect.';
        } elseif ($user['status'] === 'pending') {
            $error = "Votre compte attend la validation d'un administrateur.";
        } elseif ($user['status'] === 'disabled') {
            $error = 'Ce compte est désactivé.';
        }
        if ($error !== null || $user === null) {
            $this->render('auth/login', ['error' => $error, 'old' => ['email' => $email]], 422);

            return;
        }

        $this->attempts->clear($email, $ip);
        $this->web->auth->login((int) $user['id']);
        $this->log('connexion', 'compte', (int) $user['id']);
        $this->redirect('/orders', 'Bienvenue ' . $user['name'] . '.');
    }

    public function showRegister(): void
    {
        $this->render('auth/register');
    }

    public function register(): void
    {
        $input = new Validator($this->input());
        $name = $input->text('name', 'Le nom');
        $email = $input->email('email');
        $password = $input->newPassword('password');
        if ($this->users->findByEmail($email) !== null) {
            $input->addError('email', 'Un compte existe déjà avec cet e-mail.');
        }
        if (!$input->passes()) {
            $this->render('auth/register', ['errors' => $input->errors(), 'old' => compact('name', 'email')], 422);

            return;
        }

        $id = $this->users->register($name, $email, $password);
        $this->log('inscription', 'compte', $id);
        $this->redirect('/login', "Compte créé. Un administrateur doit le valider avant la connexion.");
    }

    public function logout(): void
    {
        $this->log('déconnexion', 'compte', $this->web->auth->id());
        $this->web->auth->logout();
        $this->redirect('/', 'Vous êtes déconnecté.');
    }
}
