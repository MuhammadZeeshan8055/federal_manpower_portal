<?php

namespace App\Livewire\Concerns;

use App\Support\QuickMasterAdd;

trait AddsMastersFromDropdown
{
    public function addMasterFromDropdown(string $kind, string $name, string $code = ''): array
    {
        $countryId = '';

        if (property_exists($this, 'country_id')) {
            $countryId = (string) $this->country_id;
        }

        $result = QuickMasterAdd::add($kind, $name, $code, $countryId);

        if (! empty($result['ok'])) {
            $this->dispatch('refresh-module-stats');
        }

        return $result;
    }
}
