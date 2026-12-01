<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class These extends Model
{
    protected $fillable = [
        'titre','auteur','resume','mot_cles','doctorant_id','directeur_id',
        'statut','date_debut','date_soutenance','fichier','publiee',
        'mention','jury','etablissement_cotutelle'
    ];
    protected $casts = [
        'publiee'         => 'boolean',
        'date_debut'      => 'date',
        'date_soutenance' => 'date',
    ];
public function documents()
{
    return $this->hasMany(DocumentThese::class)->orderBy('ordre');
}
    /** Auteur saisi pour les thèses d'archive, sinon le doctorant lié. */
    public function getNomAuteurAttribute(): ?string
    {
        $nom = $this->auteur ?: trim("{$this->doctorant?->prenom} {$this->doctorant?->nom}");

        return $nom === '' ? null : $nom;
    }

    /**
     * Les archives gardent dans « jury » la mention « Dir. : … » (avec les co-directions).
     * Elle est utilisée tant qu'elle ne contredit pas le directeur lié.
     */
    public function getNomDirecteurAttribute(): ?string
    {
        $lie = $this->directeur;

        if (str_starts_with((string) $this->jury, 'Dir. : ')) {
            $mention = trim(substr($this->jury, strlen('Dir. : ')));

            if (! $lie || mb_stripos($mention, $lie->nom) !== false) {
                return $mention;
            }
        }

        return $lie ? trim("{$lie->prenom} {$lie->nom}") : null;
    }

    /** Composition du jury à afficher (la simple mention du directeur n'en est pas une). */
    public function getCompositionJuryAttribute(): ?string
    {
        return str_starts_with((string) $this->jury, 'Dir. : ') ? null : $this->jury;
    }

    public function doctorant() { return $this->belongsTo(Doctorant::class); }
    public function directeur() { return $this->belongsTo(Enseignant::class, 'directeur_id'); }
    public function soutenance(){ return $this->hasOne(Soutenance::class); }
}

