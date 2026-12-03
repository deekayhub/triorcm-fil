<?php

namespace App\Enums;

use App\Models\User;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * The operational reports available on the Insights > Reports page.
 */
enum ReportType: string implements HasColor, HasIcon, HasLabel
{
    case ProviderPipeline = 'provider_pipeline';

    case EnrollmentPipeline = 'enrollment_pipeline';

    case PayerTurnaround = 'payer_turnaround';

    case ApprovalRate = 'approval_rate';

    case ExpiringDocuments = 'expiring_documents';

    case AttestationCompliance = 'attestation_compliance';

    case SpecialistWorkload = 'specialist_workload';

    /**
     * Human readable label for the report tab.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::ProviderPipeline => 'Provider pipeline',
            self::EnrollmentPipeline => 'Enrollment pipeline',
            self::PayerTurnaround => 'Payer turnaround',
            self::ApprovalRate => 'Approval rate',
            self::ExpiringDocuments => 'Expiring documents',
            self::AttestationCompliance => 'Attestation compliance',
            self::SpecialistWorkload => 'Specialist workload',
        };
    }

    /**
     * Short description shown above the report.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::ProviderPipeline => 'Provider roster by practice, with status and board-certification coverage.',
            self::EnrollmentPipeline => 'Enrollment volume and stage mix for every payer in the network.',
            self::PayerTurnaround => 'Average calendar days from submission to approval, grouped by payer.',
            self::ApprovalRate => 'Approved versus denied decisions, with the approval rate for each payer.',
            self::ExpiringDocuments => 'Licenses, certificates, and other credentials that are expired, missing, or inside the expiry window.',
            self::AttestationCompliance => 'Attestation status across the network, ordered by the most urgent due dates.',
            self::SpecialistWorkload => 'Open work, overdue items, and assigned books of business for every specialist.',
        };
    }

    /**
     * Filament icon used by the report tab and summary cards.
     */
    public function getIcon(): string
    {
        return match ($this) {
            self::ProviderPipeline => 'heroicon-o-user-group',
            self::EnrollmentPipeline => 'heroicon-o-rectangle-stack',
            self::PayerTurnaround => 'heroicon-o-clock',
            self::ApprovalRate => 'heroicon-o-check-badge',
            self::ExpiringDocuments => 'heroicon-o-document-minus',
            self::AttestationCompliance => 'heroicon-o-shield-check',
            self::SpecialistWorkload => 'heroicon-o-clipboard-document-list',
        };
    }

    /**
     * Filament colour used by the report tab and summary cards.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::ProviderPipeline => 'info',
            self::EnrollmentPipeline => 'primary',
            self::PayerTurnaround => 'warning',
            self::ApprovalRate => 'success',
            self::ExpiringDocuments => 'danger',
            self::AttestationCompliance => 'warning',
            self::SpecialistWorkload => 'gray',
        };
    }

    /**
     * Roles that are allowed to open the report.
     *
     * @return list<string>
     */
    public function allowedRoles(): array
    {
        return match ($this) {
            self::SpecialistWorkload => ['Super Admin', 'Admin', 'Credentialing Manager'],
            default => ['Super Admin', 'Admin', 'Credentialing Manager', 'Specialist', 'Read-only'],
        };
    }

    public function isVisibleTo(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole($this->allowedRoles());
    }

    /**
     * Report types the given user may open, in tab order.
     *
     * @return list<self>
     */
    public static function visibleFor(?User $user): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $type): bool => $type->isVisibleTo($user),
        ));
    }
}
