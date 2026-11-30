<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapfParticipante extends Model
{
    use HasFactory;

    public const MODALIDADE_INTERATIVA = 'interativa';

    public const MODALIDADE_AUTOFORMACAO = 'autoformacao';

    protected $table = 'capf_participantes';

    protected $fillable = [
        'nome_completo',
        'cpf',
        'data_nascimento',
        'email',
        'whatsapp',
        'estado_id',
        'municipio_id',
        'tipo_organizacao',
        'organizacao',
        'modalidade',
        'aceite_termos',
        'aceite_termos_em',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'aceite_termos' => 'boolean',
            'aceite_termos_em' => 'datetime',
        ];
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'municipio_id');
    }

    public function getCpfFormatadoAttribute(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->cpf);

        if (strlen($digits) !== 11) {
            return (string) $this->cpf;
        }

        return sprintf(
            '%s.%s.%s-%s',
            substr($digits, 0, 3),
            substr($digits, 3, 3),
            substr($digits, 6, 3),
            substr($digits, 9, 2),
        );
    }

    public function getWhatsappFormatadoAttribute(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp);

        if (strlen($digits) === 11) {
            return sprintf(
                '(%s) %s-%s',
                substr($digits, 0, 2),
                substr($digits, 2, 5),
                substr($digits, 7, 4),
            );
        }

        if (strlen($digits) === 10) {
            return sprintf(
                '(%s) %s-%s',
                substr($digits, 0, 2),
                substr($digits, 2, 4),
                substr($digits, 6, 4),
            );
        }

        return (string) $this->whatsapp;
    }

    public function getModalidadeLabelAttribute(): string
    {
        $modalidades = config('capf.modalidades');

        return $modalidades[$this->modalidade]['label'] ?? (string) $this->modalidade;
    }

    public function getDataNascimentoFormatadaAttribute(): string
    {
        return $this->data_nascimento ? $this->data_nascimento->format('d/m/Y') : '-';
    }
}
