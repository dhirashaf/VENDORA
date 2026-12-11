<?php

namespace App\Enums;

enum Department: string
{
    case VendorManagement = 'Vendor_Management';
    case Finance = 'Finance';
    case Engineering = 'Engineering';
    case Procurement = 'Procurement';
    case GeneralAffair = 'General_Affair';
    case Other = 'Other';

    public function label(): string
    {
        return match ($this) {
            self::VendorManagement => 'Vendor Management',
            self::Finance => 'Finance',
            self::Engineering => 'Engineering',
            self::Procurement => 'Procurement',
            self::GeneralAffair => 'General Affair',
            self::Other => 'Lainnya',
        };
    }

    /**
     * Fungsi penilai yang menilai item fungsi ini untuk jenis vendor tertentu:
     * item Engineering pada vendor Non-Trade dinilai oleh General Affair.
     */
    public function assessorFor(VendorType $vendorType): self
    {
        return match (true) {
            $this === self::Engineering && $vendorType === VendorType::NonTrade => self::GeneralAffair,
            $this === self::GeneralAffair && $vendorType === VendorType::Trade => self::Engineering,
            default => $this,
        };
    }

    /**
     * Fungsi pada kolom assessor_department form yang item-nya dinilai oleh fungsi penilai ini.
     */
    public function itemDepartment(): self
    {
        return $this === self::GeneralAffair ? self::Engineering : $this;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
