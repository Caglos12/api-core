<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $curp
 * @property string $rfc
 * @property CarbonImmutable $birth_date
 * @property string $position
 * @property string $address
 * @property string|null $personal_email
 * @property string $institutional_email
 * @property string $phone
 * @property string $emergency_contact_name
 * @property string $emergency_contact_phone
 * @property bool $is_active
 * @property-read string $full_name
 * @property-read int $age
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = [
        'first_name',
        'last_name',
        'curp',
        'rfc',
        'birth_date',
        'position',
        'address',
        'personal_email',
        'institutional_email',
        'phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }

    /** @return Attribute<string, never> */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    /** @return Attribute<int, never> */
    protected function age(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->birth_date->diffInYears(CarbonImmutable::today()));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('employees')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
