<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration pour créer la table guests dans l'application Secura.
 *
 * Crée une table pour stocker les informations des invités, avec des champs pour les données de contact,
 * le statut RSVP, la validation par scan, et les relations avec les événements. Inclut les soft deletes
 * pour la suppression logique et les index pour optimiser les requêtes. Les champs sont alignés avec le modèle
 * App\Core\Guest\Models\Guest pour gérer les invitations importées (CSV/Excel) ou ajoutées manuellement.
 *
 * @package database/migrations
 * @version 1.0
 * @see https://laravel.com/docs/migrations
 * @see App\Core\Guest\Models\Guest
 */
return new class extends Migration
{
    /**
     * Exécute la migration pour créer la table guests.
     *
     * Définit les colonnes pour l'identifiant, la relation avec l'événement, les données de contact
     * (nom, email, phone, whatsapp, address, notes), la section du billet, le statut RSVP, et les
     * timestamps pour la création, mise à jour, validation, et suppression logique. Ajoute une clé
     * étrangère vers la table events et une contrainte d'unicité pour l'email par événement.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            // Identifiant unique de l'invité
            $table->id()->comment('Identifiant unique de l\'invitation');

            // Clé étrangère vers la table events
            $table->foreignId('event_id')
                ->onDelete('cascade')
                ->comment('ID de l\'événement associé (lié à Event)');

            // Nom complet de l'invité
            $table->string('nom', 255)
                ->comment('Nom complet de l\'invité (obligatoire, max 255 caractères)');

            // Email de l'invité (optionnel, unique par événement)
            $table->string('email', 255)
                ->nullable()
                ->comment('Email pour envoi d\'invitation, unique par événement');

            // Numéro de téléphone pour appels
            $table->string('phone', 20)
                ->nullable()
                ->comment('Numéro de téléphone pour appels (format international, ex. +237xxxxxxxxx)');

            // Numéro WhatsApp
            $table->string('whatsapp', 20)
                ->nullable()
                ->comment('Numéro WhatsApp pour envoi de messages (format international, ex. +237xxxxxxxxx)');

            // Adresse complète de l'invité
            $table->string('address', 500)
                ->nullable()
                ->comment('Adresse complète (rue, ville, quartier, pour localisation/mapping)');

            // Notes additionnelles
            $table->string('notes', 500)
                ->nullable()
                ->comment('Notes additionnelles (allergies, instructions spéciales, max 500 caractères)');

            // Section du billet
            $table->string('section')
                ->default('standard')
                ->comment('Section du billet (vip/standard/other, défini dans config tickets.sections)');

            // Statut RSVP
            $table->string('rsvp_status')
                ->default('pending')
                ->comment('Statut RSVP (pending/confirmed/declined)');

            // Date de réponse RSVP
            $table->timestamp('rsvp_at')
                ->nullable()
                ->comment('Date et heure de la réponse RSVP');

            // Date de validation par scan
            $table->timestamp('validated_at')
                ->nullable()
                ->comment('Date et heure de validation par scan QR');

            // Timestamps pour création et mise à jour
            $table->timestamps();

            // Support pour suppression logique
            $table->softDeletes()->comment('Date de suppression logique pour soft deletes');

            // Index pour optimiser les requêtes
            $table->index('event_id', 'guests_event_id_index');
            $table->index('email', 'guests_email_index');
            $table->index('rsvp_status', 'guests_rsvp_status_index');

            // Contrainte d'unicité pour email par événement
            $table->unique(['event_id', 'email'], 'guests_event_email_unique');
        });
    }

    /**
     * Annule la migration en supprimant la table guests.
     *
     * Supprime la table guests et ses contraintes associées (clés étrangères, index).
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
