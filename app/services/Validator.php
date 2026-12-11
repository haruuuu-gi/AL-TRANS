<?php
class Validator
{
    private static function allEmpty(array $errors)
    {
        foreach ($errors as $m) {
            if ($m !== '') {
                return false;
            }
        }
        return true;
    }

    public static function validateRegister(array $input, ?UserRepository $repo = null)
    {
        $min = (int)(Flight::get('config')['auth']['password_min'] ?? 8);

        $errors = [
            'nom' => '', 'email' => '', 'confirm_email' => '',
            'password' => '', 'confirm_password' => '',
            'security' => '',
        ];

        $values = [
            'nom'           => trim((string)($input['nom'] ?? '')),
            'email'         => trim((string)($input['email'] ?? '')),
            'confirm_email' => trim((string)($input['confirm_email'] ?? '')),
        ];

        $password = (string)($input['password'] ?? '');
        $confirm  = (string)($input['confirm_password'] ?? '');

        // La base n'a pas de contrainte de longueur : c'est ici qu'on contrôle
        if (mb_strlen($values['nom']) < 2 || mb_strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }

        if ($values['email'] === '') {
            $errors['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'email n'est pas valide (ex: nom@domaine.com).";
        }

        if ($values['confirm_email'] === '') {
            $errors['confirm_email'] = 'Veuillez confirmer votre email.';
        } elseif (strcasecmp($values['email'], $values['confirm_email']) !== 0) {
            $errors['confirm_email'] = 'Les emails ne correspondent pas.';
            if ($errors['email'] === '') {
                $errors['email'] = 'Vérifiez vos emails.';
            }
        }

        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        } elseif (mb_strlen($password) < $min) {
            $errors['password'] = "Le mot de passe doit contenir au moins $min caractères.";
        }

        if ($confirm === '') {
            $errors['confirm_password'] = 'Veuillez confirmer le mot de passe.';
        } elseif ($password !== $confirm) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($repo && $errors['email'] === '' && $repo->emailExists($values['email'])) {
            $errors['email'] = 'Cet email est déjà utilisé.';
        }

        $errors['security'] = SecurityQuestions::validationError($input) ?? '';

        return ['ok' => self::allEmpty($errors), 'errors' => $errors, 'values' => $values];
    }

    // À la connexion, on ne révèle pas la règle de longueur : seul le vide est contrôlé
    public static function validateLogin(array $input)
    {
        $errors = ['email' => '', 'password' => ''];
        $values = ['email' => trim((string)($input['email'] ?? ''))];
        $password = (string)($input['password'] ?? '');

        if ($values['email'] === '') {
            $errors['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'email n'est pas valide.";
        }

        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        }

        return ['ok' => self::allEmpty($errors), 'errors' => $errors, 'values' => $values];
    }
}
