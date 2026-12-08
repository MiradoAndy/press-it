<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use App\Support\Validator;
use App\Support\Web;

/**
 * Profil du compte connecté. Seuls le nom, l'e-mail et le mot de passe sont
 * lus : un champ « role » envoyé par le navigateur est ignoré.
 */
class ProfileController extends Controller
{
    public function __construct(Web $web, private UserRepository $users)
    {
        parent::__construct($web);
    }

    public function show(): void
    {
        $this->form();
    }

    public function update(): void
    {
        $user = (array) $this->web->auth->user();
        $input = new Validator($this->input());
        $name = $input->text('name', 'Le nom');
        $email = $input->email('email');
        if ($email !== $user['email']) {
            // Changer l'identifiant de connexion demande une vérification.
            if (!password_verify($input->value('current_password'), $user['password_hash'])) {
                $input->addError('current_password', "Saisissez votre mot de passe pour changer d'e-mail.");
            }
            if ($this->users->findByEmail($email) !== null) {
                $input->addError('email', 'Cet e-mail est déjà utilisé.');
            }
        }
        if (!$input->passes()) {
            $this->form($input->errors(), compact('name', 'email'));

            return;
        }

        $this->users->updateProfile((int) $user['id'], $name, $email);
        $this->log('modification du profil', 'compte', (int) $user['id']);
        $this->redirect('/profile', 'Profil mis à jour.');
    }

    public function updatePassword(): void
    {
        $user = (array) $this->web->auth->user();
        $input = new Validator($this->input());
        $password = $input->newPassword('password');
        if (!password_verify((string) ($this->input()['old_password'] ?? ''), $user['password_hash'])) {
            $input->addError('old_password', 'Ancien mot de passe incorrect.');
        }
        if (!$input->passes()) {
            $this->form($input->errors());

            return;
        }

        $this->users->updatePassword((int) $user['id'], $password);
        $this->web->auth->login((int) $user['id']);
        $this->log('changement de mot de passe', 'compte', (int) $user['id']);
        $this->redirect('/profile', 'Mot de passe modifié.');
    }

    /**
     * @param array<string,string> $errors
     * @param array<string,string> $old
     */
    private function form(array $errors = [], array $old = []): void
    {
        $old += (array) $this->web->auth->user();
        $this->render('profile/show', compact('errors', 'old'), $errors === [] ? 200 : 422);
    }
}
