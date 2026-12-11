<?php

namespace App\Enums;

enum RoleCode: string
{
    case VmSpecialist = 'VM_SPECIALIST';
    case Assessor = 'ASSESSOR';
    case PvmManager = 'PVM_MANAGER';
    case User = 'USER';
    case GeneralAffair = 'GENERAL_AFFAIR';

    public function label(): string
    {
        return match ($this) {
            self::VmSpecialist => 'Vendor Management Specialist',
            self::Assessor => 'Penilai',
            self::PvmManager => 'PVM Manager',
            self::User => 'User',
            self::GeneralAffair => 'General Affair',
        };
    }

    /**
     * Peran yang berhak mengisi form penilaian sesuai fungsinya; Vendor Management Specialist
     * mengisi item kepatuhan, legalitas, dan keberlanjutan (kategori F dan G).
     *
     * @return list<self>
     */
    public static function assessorRoles(): array
    {
        return [self::Assessor, self::GeneralAffair, self::VmSpecialist];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
