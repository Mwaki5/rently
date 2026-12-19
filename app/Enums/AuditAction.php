<?php

namespace App\Enums;

enum AuditAction: string
{
    case PropertyCreated = 'property.created';
    case PropertyUpdated = 'property.updated';
    case PropertyDeleted = 'property.deleted';

    case UnitTypeCreated = 'unit_type.created';
    case UnitTypeUpdated = 'unit_type.updated';
    case UnitTypeDeleted = 'unit_type.deleted';

    case UnitCreated = 'unit.created';
    case UnitUpdated = 'unit.updated';
    case UnitDeleted = 'unit.deleted';

    case TenantCreated = 'tenant.created';
    case TenantUpdated = 'tenant.updated';
    case TenancyEnded = 'tenancy.ended';
    case TenantDeleted = 'tenant.deleted';

    case LeaseUpdated = 'lease.updated';
    case DepositRefundRecorded = 'lease.refund_recorded';

    case InvoiceIssued = 'invoice.issued';
    case InvoiceVoided = 'invoice.voided';

    case PaymentRecorded = 'payment.recorded';
    case PaymentSettled = 'payment.settled';
    case PaymentFailed = 'payment.failed';
    case PaymentVoided = 'payment.voided';

    case AccountRegistered = 'account.registered';
    case AccountApproved = 'account.approved';
    case AccountSuspended = 'account.suspended';
    case AccountReactivated = 'account.reactivated';
    case AccountDeleted = 'account.deleted';
    case AccountSettingsUpdated = 'account.settings_updated';

    case MaintenanceRequestCreated = 'maintenance_request.created';
    case MaintenanceRequestUpdated = 'maintenance_request.updated';
    case MaintenanceRequestDeleted = 'maintenance_request.deleted';

    case ProfileUpdated = 'profile.updated';
    case PasswordChanged = 'password.changed';

    public function label(): string
    {
        return match ($this) {
            self::PropertyCreated => 'Created property',
            self::PropertyUpdated => 'Updated property',
            self::PropertyDeleted => 'Deleted property',
            self::UnitTypeCreated => 'Created unit type',
            self::UnitTypeUpdated => 'Updated unit type',
            self::UnitTypeDeleted => 'Deleted unit type',
            self::UnitCreated => 'Created unit',
            self::UnitUpdated => 'Updated unit',
            self::UnitDeleted => 'Deleted unit',
            self::TenantCreated => 'Added tenant',
            self::TenantUpdated => 'Updated tenant',
            self::TenancyEnded => 'Ended tenancy',
            self::TenantDeleted => 'Deleted tenant',
            self::LeaseUpdated => 'Updated lease terms',
            self::DepositRefundRecorded => 'Recorded deposit refund',
            self::InvoiceIssued => 'Issued invoice',
            self::InvoiceVoided => 'Voided invoice',
            self::PaymentRecorded => 'Recorded payment',
            self::PaymentSettled => 'Settled payment',
            self::PaymentFailed => 'Failed payment',
            self::PaymentVoided => 'Voided payment',
            self::AccountRegistered => 'Registered account',
            self::AccountApproved => 'Approved account',
            self::AccountSuspended => 'Suspended account',
            self::AccountReactivated => 'Reactivated account',
            self::AccountDeleted => 'Deleted account',
            self::AccountSettingsUpdated => 'Updated account settings',
            self::MaintenanceRequestCreated => 'Logged maintenance request',
            self::MaintenanceRequestUpdated => 'Updated maintenance request',
            self::MaintenanceRequestDeleted => 'Deleted maintenance request',
            self::ProfileUpdated => 'Updated profile',
            self::PasswordChanged => 'Changed password',
        };
    }
}
