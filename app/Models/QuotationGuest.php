<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationGuest extends Model
{
    public const GENDER_MALE = 'male';
    public const GENDER_FEMALE = 'female';

    public const GENDERS = [
        self::GENDER_MALE,
        self::GENDER_FEMALE,
    ];

    public const GUEST_TYPE_ADULT = 'adult';
    public const GUEST_TYPE_CHILDREN = 'children';

    public const GUEST_TYPES = [
        self::GUEST_TYPE_ADULT,
        self::GUEST_TYPE_CHILDREN,
    ];

    public const ID_TYPE_VISA = 'visa';
    public const ID_TYPE_PASSPORT = 'passport';
    public const ID_TYPE_ID_CARD = 'id_card';
    public const ID_TYPE_OTHER = 'other';

    public const ID_TYPES = [
        self::ID_TYPE_VISA,
        self::ID_TYPE_PASSPORT,
        self::ID_TYPE_ID_CARD,
        self::ID_TYPE_OTHER,
    ];

    protected $fillable = [
        'quotation_id',
        'guest_name',
        'mandarin_name',
        'gender',
        'guest_type',
        'contact',
        'id_type',
        'id_number',
        'id_document_path',
    ];

    protected $casts = [
        'quotation_id' => 'integer',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function displayName(): string
    {
        $name = trim((string) ($this->guest_name ?? ''));
        $mandarinName = trim((string) ($this->mandarin_name ?? ''));

        if ($name === '') {
            return $mandarinName;
        }

        return $mandarinName !== '' ? $name . ' (' . $mandarinName . ')' : $name;
    }
}
