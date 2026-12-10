<?php

namespace App\Notifications;

use App\Models\Seance;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification envoyée à chaque étape du circuit de signatures.
 * Canal « database » : cloche dans l'application.
 * Canal « mail » : avec MAIL_MAILER=log, l'email est écrit dans storage/logs/laravel.log.
 */
class SeanceNotification extends Notification
{
    public function __construct(
        public Seance $seance,
        public string $message,
    ) {
    }

    public function via(object $notifiable): array
    {
        // Pas d'email (compte créé avec un téléphone seulement) : notification dans l'application uniquement
        return $notifiable->email ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Cahier de texte : '.$this->seance->cahier->matiere->libelle)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->message)
            ->action('Voir la séance', route('seances.show', $this->seance))
            ->salutation('Cahier de texte numérique, UTM');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'seance_id' => $this->seance->id,
            'cahier_id' => $this->seance->cahier_id,
            'message' => $this->message,
            'url' => route('seances.show', $this->seance),
        ];
    }
}
