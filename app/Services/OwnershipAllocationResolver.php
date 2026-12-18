<?php

namespace App\Services;

use App\Data\OwnershipAllocation;
use App\Models\AllocationRule;
use App\Models\ShareholderLevel;
use Illuminate\Validation\ValidationException;

class OwnershipAllocationResolver
{
    public function resolve(AllocationRule $rule, ShareholderLevel $level): OwnershipAllocation
    {
        $allocation = $rule->rule_data['allocations_by_level'][$level->code] ?? null;

        if (! is_array($allocation)) {
            throw ValidationException::withMessages([
                'allocation_rule' => 'The approved allocation rule has no allocation for this shareholder level.',
            ]);
        }

        $units = $this->decimalString($allocation['ownership_units'] ?? null, 'ownership units', 16);
        $percentage = $this->decimalString($allocation['ownership_percentage'] ?? null, 'ownership percentage', 4);

        if ($units === null && $percentage === null) {
            throw ValidationException::withMessages([
                'allocation_rule' => 'The approved allocation rule does not specify an ownership allocation.',
            ]);
        }

        if ($percentage !== null && $this->percentageExceedsMaximum($percentage)) {
            throw ValidationException::withMessages([
                'allocation_rule' => 'The approved allocation percentage is outside its valid range.',
            ]);
        }

        return new OwnershipAllocation($units, $percentage);
    }

    private function decimalString(mixed $value, string $label, int $integerDigits): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            $value = (string) $value;
        }

        $integerPattern = '(?:0|[1-9][0-9]{0,'.($integerDigits - 1).'})';

        if (! is_string($value)
            || ! preg_match('/^'.$integerPattern.'(?:\.[0-9]{1,8})?$/D', $value)) {
            throw ValidationException::withMessages([
                'allocation_rule' => "The approved rule's {$label} must be a plain decimal string with at most eight decimal places.",
            ]);
        }

        if (preg_match('/^0(?:\.0{1,8})?$/', $value)) {
            throw ValidationException::withMessages([
                'allocation_rule' => "The approved rule's {$label} must be greater than zero.",
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return $whole.'.'.str_pad($fraction, 8, '0');
    }

    private function percentageExceedsMaximum(string $percentage): bool
    {
        [$whole, $fraction] = array_pad(explode('.', $percentage, 2), 2, '');

        return (int) $whole > 100 || ((int) $whole === 100 && trim($fraction, '0') !== '');
    }
}
