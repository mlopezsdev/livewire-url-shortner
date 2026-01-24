<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Url extends Model
{
    /** @use HasFactory<\Database\Factories\UrlFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'original_url',
        'short_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the URL.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the clicks for the URL.
     *
     * @return HasMany<UrlClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(UrlClick::class);
    }

    /**
     * Get the total number of clicks for this URL.
     */
    public function getClicksCount(): int
    {
        return $this->clicks()->count();
    }

    /**
     * Get the number of QR code scans for this URL.
     */
    public function getQrScansCount(): int
    {
        return $this->clicks()->where('is_qr_scan', true)->count();
    }

    /**
     * Get the number of regular (non-QR) clicks for this URL.
     */
    public function getRegularClicksCount(): int
    {
        return $this->clicks()->where('is_qr_scan', false)->count();
    }

    /**
     * Get the percentage breakdown of clicks.
     *
     * @return array{regular: float, qr: float}
     */
    public function getClicksPercentage(): array
    {
        $total = $this->getClicksCount();

        if ($total === 0) {
            return ['regular' => 0, 'qr' => 0];
        }

        $regular = $this->getRegularClicksCount();
        $qr = $this->getQrScansCount();

        return [
            'regular' => round(($regular / $total) * 100, 1),
            'qr' => round(($qr / $total) * 100, 1),
        ];
    }
}
