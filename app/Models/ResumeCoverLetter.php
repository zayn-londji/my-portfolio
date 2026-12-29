<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ResumeCoverLetter extends Model
{
    protected $fillable = [
        'uuid',
        'resume_id',
        'user_id',
        'title',
        'recipient_name',
        'recipient_role',
        'recipient_company',
        'recipient_address',
        'location_date',
        'subject',
        'salutation',
        'body',
        'closing',
        'signature_name',
        'inherit_resume_design',
    ];

    protected function casts(): array
    {
        return [
            'inherit_resume_design' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $letter): void {
            if (blank($letter->uuid)) {
                $letter->uuid = Str::uuid()->toString();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultForResume(Resume $resume): array
    {
        $basics = $resume->resolvedBasics();
        $city = trim((string) ($basics['location'] ?? ''));
        $fullName = trim((string) ($basics['full_name'] ?? ''));
        $locale = $resume->locale ?: 'fr';
        $dateFormatted = now()->locale($locale === 'en' ? 'en' : ($locale === 'es' ? 'es' : ($locale === 'de' ? 'de' : 'fr')))->translatedFormat('d F Y');
        $locationDate = $city !== '' ? "{$city}, le {$dateFormatted}" : $dateFormatted;

        if ($locale === 'en') {
            return [
                'title' => 'Cover Letter — '.$resume->title,
                'recipient_name' => '',
                'recipient_role' => 'Hiring Manager',
                'recipient_company' => '',
                'recipient_address' => '',
                'location_date' => $city !== '' ? "{$city}, ".now()->format('F d, Y') : now()->format('F d, Y'),
                'subject' => 'Application: '.($basics['headline'] ?: 'Position'),
                'salutation' => 'Dear Hiring Manager,',
                'body' => "I am writing to express my strong interest in joining your team. With hands-on experience in delivering measurable results, I combine strategic clarity with reliable execution.\n\nIn my recent roles, I have led high-impact projects that directly improved acquisition, operational efficiency, and growth. I would welcome the opportunity to bring this same rigor to your organization.\n\nI look forward to discussing how my background aligns with your current priorities.",
                'closing' => 'Best regards,',
                'signature_name' => $fullName,
                'inherit_resume_design' => true,
            ];
        }

        if ($locale === 'es') {
            return [
                'title' => 'Carta de presentación — '.$resume->title,
                'recipient_name' => '',
                'recipient_role' => 'Responsable de selección',
                'recipient_company' => '',
                'recipient_address' => '',
                'location_date' => $city !== '' ? "{$city}, {$dateFormatted}" : $dateFormatted,
                'subject' => 'Candidatura: '.($basics['headline'] ?: 'Puesto'),
                'salutation' => 'Estimado/a responsable,',
                'body' => "Me dirijo a ustedes con gran interés para presentar mi candidatura. A lo largo de mi trayectoria he liderado proyectos estratégicos orientados a resultados medibles.\n\nEstaría encantado/a de ampliar esta información en una entrevista.",
                'closing' => 'Atentamente,',
                'signature_name' => $fullName,
                'inherit_resume_design' => true,
            ];
        }

        if ($locale === 'de') {
            return [
                'title' => 'Anschreiben — '.$resume->title,
                'recipient_name' => '',
                'recipient_role' => 'Personalabteilung',
                'recipient_company' => '',
                'recipient_address' => '',
                'location_date' => $city !== '' ? "{$city}, ".now()->format('d.m.Y') : now()->format('d.m.Y'),
                'subject' => 'Bewerbung als '.($basics['headline'] ?: 'Fachkraft'),
                'salutation' => 'Sehr geehrte Damen und Herren,',
                'body' => "mit großem Interesse bewerbe ich mich auf die ausgeschriebene Position. Durch meine bisherige Erfahrung verbinde ich strategisches Denken mit messbarer Umsetzung.\n\nÜber die Gelegenheit zu einem persönlichen Gespräch freue ich mich sehr.",
                'closing' => 'Mit freundlichen Grüßen,',
                'signature_name' => $fullName,
                'inherit_resume_design' => true,
            ];
        }

        return [
            'title' => 'Lettre de motivation — '.$resume->title,
            'recipient_name' => '',
            'recipient_role' => 'Direction / Recrutement',
            'recipient_company' => '',
            'recipient_address' => '',
            'location_date' => $locationDate,
            'subject' => 'Candidature — '.($basics['headline'] ?: 'Poste visé'),
            'salutation' => 'Madame, Monsieur,',
            'body' => "C’est avec un vif intérêt que je vous soumets ma candidature. Mon parcours m’a permis d’allier vision stratégique, maîtrise technique et exécution rigoureuse au service de résultats mesurables.\n\nAu cours de mes dernières missions, j’ai piloté des projets structurants générant un impact concret sur la croissance et l’efficacité opérationnelle. Je souhaite aujourd’hui mettre cette dynamique au service de vos priorités.\n\nJe reste à votre disposition pour échanger plus en détail lors d’un entretien.",
            'closing' => 'Je vous prie d’agréer, Madame, Monsieur, l’expression de mes salutations distinguées.',
            'signature_name' => $fullName,
            'inherit_resume_design' => true,
        ];
    }
}
