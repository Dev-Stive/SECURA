<?php

namespace App\Models;

use App\Core\Event\Models\Event;
use App\Core\Scan\Models\Scan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Kreait\Firebase\Factory as FirebaseFactory;
use Kreait\Firebase\Exception\RuntimeException as FirebaseRuntimeException;
use Illuminate\Support\Facades\App;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Modèle représentant un invité (guest) dans Secura.
 *
 * Gère invitations importées (CSV/Excel) ou ajoutées manuellement (non liés à User : simple données contact).
 * Attributs réfléchis pour événements : nom, email, phone (appel), whatsapp, address (lieu contact), notes (allergies/préférences), rsvp_status (confirmed/declined/pending).
 * Relations : Event (appartient), Scans (validations). Firebase sync realtime (guests/{event_id}/{id} pour status RSVP/validated).
 * Méthodes utilitaires : hasContact (email/phone/whatsapp), getFullContact (formaté), toArrayForImport (CSV), isVip (section), syncToFirebase, toFirebaseArray.
 * Boot : Log import/manual add, auto-set RSVP 'pending', log. Casts complets, soft deletes. Pas de QR gen (service), focus data.
 *
 * @package App\Models
 * @version 1.0
 * @see https://laravel.com/docs/eloquent
 * @see https://firebase-php.readthedocs.io/en/stable/
 *
 * @property int $id Identifiant unique de l'invitation
 * @property int $event_id ID de l'événement (lié à Event)
 * @property string $nom Nom complet de l'invité (required, max 255)
 * @property string|null $email E-mail (pour envoi invitation, unique per event)
 * @property string|null $phone Numéro téléphone appel (format +237xxxxxxxxx)
 * @property string|null $whatsapp Numéro WhatsApp (format +237xxxxxxxxx, pour SMS/Whatsapp envoi)
 * @property string|null $address Adresse complète (rue, ville, quartier, pour localisation/mapping)
 * @property string|null $notes Notes additionnelles (allergies, instructions spéciales, max 500)
 * @property string $section Section billet (vip/standard/other, from config tickets.sections)
 * @property string $rsvp_status Status RSVP (pending/confirmed/declined)
 * @property \Illuminate\Support\Carbon|null $rsvp_at Date RSVP réponse
 * @property \Illuminate\Support\Carbon|null $validated_at Date validation (scan)
 * @property \Illuminate\Support\Carbon|null $created_at Date création (import/manual)
 * @property \Illuminate\Support\Carbon|null $updated_at Date mise à jour
 * @property \Illuminate\Support\Carbon|null $deleted_at Date suppression logique
 
 * @property-read bool $has_contact Au moins email/phone/whatsapp présent
 * @property-read string $full_contact Formaté (email ; phone ; whatsapp)
 * @property-read bool $is_vip Section 'vip' (priorité accès)
 * @property-read bool $rsvp_confirmed RSVP 'confirmed'
 * @property-read bool $is_validated Validé (validated_at non null)
 * @property-read array $template_config Config template section (from config tickets.sections.{section})
 * @property-read string $firebase_ref Référence Firebase (guests/{event_id}/{id})
 * @property-read array $import_data Array pour CSV export (nom,email,phone,etc.)
 * @property-read bool $has_notes Notes non vides
 * @property-read bool $has_address Adresse complète
 */
class Guest extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Nom de la table associée au modèle.
     *
     * @var string
     */
    protected $table = 'guests';

    /**
     * Attributs de masse pouvant être assignés.
     *
     * Inclut event_id, nom, email, phone, whatsapp, address, notes, section, rsvp_status.
     *
     * @var array<string>
     */
    protected $fillable = [
        'event_id',
        'nom',
        'email',
        'phone',
        'whatsapp',
        'address',
        'notes',
        'section',
        'rsvp_status',
    ];

    /**
     * Casting des attributs vers types spécifiques.
     *
     * Casts : string pour nom/email/etc., bool pour rsvp_status, datetime pour timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rsvp_status' => 'string',
            'rsvp_at' => 'datetime',
            'validated_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Boot du modèle.
     *
     * Auto-set RSVP 'pending' sur création, log import/manual, clear Firebase if deleted.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($guest) {
            $guest->rsvp_status = 'pending';
            $guest->syncToFirebase();
            Log::info('Guest créé.', ['guest_id' => $guest->id, 'event_id' => $guest->event_id, 'nom' => substr($guest->nom, 0, 1) . '...']);
        });

        static::updated(function ($guest) {
            $guest->syncToFirebase();
            Log::info('Guest mis à jour.', ['guest_id' => $guest->id, 'changes' => $guest->getChanges()]);
        });

        static::deleted(function ($guest) {
            $guest->clearFirebaseRef();
            Log::info('Guest supprimé.', ['guest_id' => $guest->id]);
        });
    }

    /**
     * Vérifie si l'invité a un contact (email/phone/whatsapp).
     *
     * @return bool
     */
    public function hasContact(): bool
    {
        return !empty($this->email) || !empty($this->phone) || !empty($this->whatsapp);
    }

    /**
     * Retourne contact complet formaté (email ; phone ; whatsapp).
     *
     * @return string
     */
    public function getFullContactAttribute(): string
    {
        $contacts = [];
        if (!empty($this->email)) $contacts[] = $this->email;
        if (!empty($this->phone)) $contacts[] = $this->phone;
        if (!empty($this->whatsapp)) $contacts[] = $this->whatsapp;
        return implode('; ', $contacts);
    }

    /**
     * Vérifie si section VIP.
     *
     * @return bool
     */
    public function isVip(): bool
    {
        return $this->section === 'vip';
    }

    /**
     * Vérifie si RSVP confirmé.
     *
     * @return bool
     */
    public function rsvpConfirmed(): bool
    {
        return $this->rsvp_status === 'confirmed';
    }

    /**
     * Vérifie si validé (scan timestamp).
     *
     * @return bool
     */
    public function isValidated(): bool
    {
        return !is_null($this->validated_at);
    }

    /**
     * Vérifie si notes présentes.
     *
     * @return bool
     */
    public function hasNotes(): bool
    {
        return !empty($this->notes);
    }

    /**
     * Vérifie si adresse complète.
     *
     * @return bool
     */
    public function hasAddress(): bool
    {
        return !empty($this->address);
    }

    /**
     * Retourne config template selon section (from config).
     *
     * @return array
     */
    public function getTemplateConfigAttribute(): array
    {
        $section = $this->section ?? 'standard';
        return Config::get("templates.sections.{$section}", []);
    }

    /**
     * Retourne array pour CSV import/export (nom,email,phone,etc.).
     *
     * @return array
     */
    public function toArrayForImport(): array
    {
        return [
            'nom' => $this->nom,
            'email' => $this->email,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'address' => $this->address,
            'section' => $this->section,
            'notes' => $this->notes,
            'rsvp_status' => $this->rsvp_status,
            'rsvp_at' => $this->rsvp_at?->format('Y-m-d H:i:s'),
            'validated_at' => $this->validated_at?->format('Y-m-d H:i:s'),
        ];
    }

    
    /**
     * Retourne données Firebase (nom, contacts, RSVP, section, status).
     *
     * @return array
     */
    public function toFirebaseArray(): array
    {
        return [
            'id' => (int) $this->id,
            'event_id' => (int) $this->event_id,
            'nom' => (string) $this->nom,
            'email' => (string) $this->email,
            'phone' => (string) $this->phone,
            'whatsapp' => (string) $this->whatsapp,
            'address' => (string) $this->address,
            'notes' => (string) $this->notes,
            'section' => (string) $this->section,
            'rsvp_status' => (string) $this->rsvp_status,
            'rsvp_at' => $this->rsvp_at?->toIso8601String(),
            'validated_at' => $this->validated_at?->toIso8601String(),
            'is_validated' => (bool) $this->isValidated(),
            'is_vip' => (bool) $this->isVip(),
            'has_contact' => (bool) $this->hasContact(),
            'full_contact' => (string) $this->full_contact,
            'has_notes' => (bool) $this->hasNotes(),
            'has_address' => (bool) $this->hasAddress(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
