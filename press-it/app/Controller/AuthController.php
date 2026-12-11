<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\LoginAttemptRepository;
use App\Repository\UserRepository;
use App\Support\EmailVerification;
use App\Support\Validator;
use App\Support\Web;
use flight\Session;

/** Inscription, connexion et déconnexion. */
class AuthController extends Controller
{
    public function __construct(
        Web $web,
        private UserRepository $users,
        private LoginAttemptRepository $attempts,
        private Session $session,
        private EmailVerification $verification
    ) {
        parent::__construct($web);
    }

    public function showLogin(): void
    {
        // L'e-mail bloqué est gardé en session : le blocage reste affiché après un rechargement.
        $email = (string) $this->session->get('blocked_email');
        $seconds = $email === '' ? 0 : $this->attempts->secondsBlocked($email, $this->ip());
        if ($seconds === 0) {
            $this->session->delete('blocked_email');
            $this->render('auth/login');

            return;
        }

        $this->render('auth/login', ['locked' => $seconds, 'old' => ['email' => $email]], 429);
    }

    public function login(): void
    {
        $input = new Validator($this->input());
        $email = mb_strtolower($input->value('email'));
        $ip = $this->ip();
        // Même réponse que le compte existe ou non, et mot de passe non vérifié pendant le blocage.
        if ($this->attempts->secondsBlocked($email, $ip) > 0) {
            $this->showBlocked($email);

            return;
        }
        $user = $this->users->findByEmail($email);

        $error = null;
        if ($user === null || !password_verify($input->value('password'), $user['password_hash'])) {
            $this->attempts->recordFailure($email, $ip);
            // Seul le compte visé est noté : jamais le mot de passe ni le texte saisi.
            $target = $user === null ? null : (int) $user['id'];
            $this->web->audit->record($target, 'connexion échouée', 'compte', $target);
            if ($this->attempts->secondsBlocked($email, $ip) > 0) {
                $this->showBlocked($email);

                return;
            }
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

    /** Redirection : recharger la page ne renvoie pas le formulaire. */
    private function showBlocked(string $email): void
    {
        $this->session->set('blocked_email', $email);
        $this->redirect('/login');
    }

    private function ip(): string
    {
        return (string) $this->web->app->request()->ip;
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
        $this->verification->send($id, $email);
        $this->redirect('/login', 'Compte créé. Confirmez votre adresse avec le lien reçu par e-mail ; un administrateur doit aussi valider le compte.');
    }

    public function logout(): void
    {
        $this->log('déconnexion', 'compte', $this->web->auth->id());
        $this->web->auth->logout();
        $this->redirect('/', 'Vous êtes déconnecté.');
    }
}
