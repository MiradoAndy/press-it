<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\EmailVerificationRepository;
use App\Repository\PreferenceRepository;
use App\Repository\UserRepository;
use App\Support\EmailVerification;
use App\Support\Validator;
use App\Support\Web;

/**
 * Profil du compte connecté. Seuls le nom, l'e-mail et le mot de passe sont
 * lus : un champ « role » envoyé par le navigateur est ignoré.
 */
class ProfileController extends Controller
{
    public function __construct(
        Web $web,
        private UserRepository $users,
        private EmailVerificationRepository $verifications,
        private EmailVerification $verification,
        private PreferenceRepository $preferences
    ) {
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

        $this->users->updateName((int) $user['id'], $name);
        $this->log('modification du profil', 'compte', (int) $user['id']);
        if ($email === $user['email']) {
            $this->redirect('/profile', 'Profil mis à jour.');

            return;
        }
        // L'ancienne adresse reste active jusqu'à la confirmation de la nouvelle.
        if (!$this->verification->send((int) $user['id'], $email)) {
            $this->redirect('/profile', null, 'Trop de demandes pour cette adresse. Réessayez dans 15 minutes.');

            return;
        }
        $this->log("demande de changement d'e-mail", 'compte', (int) $user['id']);
        $this->redirect('/profile', "Confirmez la nouvelle adresse avec le lien envoyé à {$email}.");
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

    public function updatePreferences(): void
    {
        $input = new Validator($this->input());
        $language = $input->value('language');
        if (!isset(PreferenceRepository::LANGUAGES[$language])) {
            $this->redirect('/profile', null, 'Langue non disponible.');

            return;
        }
        $this->preferences->save($this->web->auth->id(), $language, $input->value('notifications') === '1');
        $this->redirect('/profile', 'Préférences enregistrées.');
    }

    /**
     * @param array<string,string> $errors
     * @param array<string,string> $old
     */
    private function form(array $errors = [], array $old = []): void
    {
        $user = (array) $this->web->auth->user();
        $old += $user;
        $pending = $this->verifications->pendingEmail((int) $user['id']);
        $preferences = $this->preferences->get((int) $user['id']);
        $languages = PreferenceRepository::LANGUAGES;
        $this->render(
            'profile/show',
            compact('errors', 'old', 'pending', 'preferences', 'languages'),
            $errors === [] ? 200 : 422
        );
    }
}
