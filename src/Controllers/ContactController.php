<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Res;
use App\Core\Validator;

final class ContactController
{
    public function envoyer(Request $r): Res
    {
        // le gérant et les employés ne passent pas par le formulaire de contact
        $u = Auth::utilisateur($r);
        if ($u !== null && in_array($u['role'], Auth::STAFF, true)) {
            throw new HttpException(403, 'Le formulaire de contact est réservé aux visiteurs et aux clients.');
        }

        $titre = Validator::str($r->body['titre'] ?? null, 1, 100) ?? throw new HttpException(400, 'Le titre est obligatoire.');
        $email = Validator::email($r->body['email'] ?? null) ?? throw new HttpException(400, 'Email invalide.');
        $description = Validator::str($r->body['description'] ?? null, 1, 2000) ?? throw new HttpException(400, 'La description est obligatoire.');
        Db::run('INSERT INTO contact_message (titre, email, description, date_message) VALUES (?,?,?,?)', [$titre, $email, $description, Db::now()]);
        //la demande est envoyée par mail à l'entreprise ; on peut répondre directement au visiteur
        Mailer::send(Env::get('MAIL_TO', 'contact@vite-gourmand.fr'), "[Contact] $titre", "Message de $email :\n\n$description", $email);
        return new Res(['message' => 'Message envoyé.'], 201);
    }

    public function liste(Request $r): Res
    {
        // seuls le gérant et les employés voient les messages reçus
        $u = Auth::utilisateur($r);
        if ($u === null || !in_array($u['role'], Auth::STAFF, true)) {
            throw new HttpException(403, 'Accès réservé au gérant et aux employés.');
        }

        $messages = Db::run('SELECT id, titre, email, description, date_message FROM contact_message ORDER BY date_message DESC')->fetchAll();
        return new Res(['messages' => $messages]);
    }
}