<?php

namespace App\Enums;

/**
 * Rekomendasi otomatis sesuai Ringkasan Hasil form Vendor Performance Evaluation (FR-15).
 */
enum Recommendation: string
{
    case Preferred = 'Preferred';
    case Approved = 'Approved';
    case Conditional = 'Conditional';
    case BlacklistReview = 'Blacklist_Review';
    case CannotBeCalculated = 'Cannot_Be_Calculated';

    public function label(): string
    {
        return match ($this) {
            self::Preferred => 'Preferred Vendor',
            self::Approved => 'Approved Vendor',
            self::Conditional => 'Conditional Vendor',
            self::BlacklistReview => 'Blacklist/Review Vendor',
            self::CannotBeCalculated => 'Belum Dapat Dihitung',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Preferred => 'success',
            self::Approved => 'primary',
            self::Conditional => 'warning',
            self::BlacklistReview => 'danger',
            self::CannotBeCalculated => 'secondary',
        };
    }

    /**
     * Pencapaian di bawah Approved Vendor (Conditional atau Blacklist/Review) membuka tindak lanjut otomatis (FR-18).
     */
    public function requiresFollowUp(): bool
    {
        return in_array($this, [self::Conditional, self::BlacklistReview], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
