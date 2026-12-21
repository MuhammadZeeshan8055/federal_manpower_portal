<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\CareOff;
use App\Models\Company;
use App\Models\Country;
use App\Models\ProcessStatus;
use App\Models\Trade;
use App\Models\User;

class QuickMasterAdd
{
    public static function add(string $kind, string $name, string $code = '', string $countryId = ''): array
    {
        $user = auth()->user();
        $name = trim($name);
        $code = strtoupper(trim($code));

        if (! $user instanceof User) {
            return self::fail('Please sign in again.');
        }

        if ($name === '') {
            return self::fail('Type a name first.');
        }

        return match ($kind) {
            'trade' => self::addTrade($user, $name),
            'country' => self::addCountry($user, $name, $code),
            'care_off' => self::addCareOff($user, $name),
            'company' => self::addCompany($user, $name, $countryId, 'employer'),
            'university' => self::addCompany($user, $name, $countryId, 'university'),
            'process_status' => self::addProcessStatus($user, $name),
            'batch' => self::addBatch($user, $name),
            default => self::fail('This list cannot be updated here.'),
        };
    }

    public static function canAddFromClientForm(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->canManage('clients', 'create')
            || $user->canManage('clients', 'list');
    }

    private static function addTrade(User $user, string $name): array
    {
        if (! self::canAddFromClientForm($user) && ! $user->canManage('operations', 'trades')) {
            return self::fail('You cannot add a trade.');
        }

        if (strlen($name) > 160) {
            return self::fail('Trade name is too long.');
        }

        $trade = Trade::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($trade) {
            if (! $trade->is_active) {
                $trade->is_active = true;
                $trade->save();
            }

            return self::ok($trade->id, $trade->name);
        }

        $trade = Trade::query()->create([
            'name' => $name,
            'is_active' => true,
        ]);

        return self::ok($trade->id, $trade->name);
    }

    private static function addCountry(User $user, string $name, string $code): array
    {
        if (
            ! self::canAddFromClientForm($user)
            && ! $user->canManage('operations', 'countries')
            && ! $user->canManage('operations', 'companies')
            && ! $user->canManage('operations', 'universities')
        ) {
            return self::fail('You cannot add a country.');
        }

        if (strlen($name) > 120) {
            return self::fail('Country name is too long.');
        }

        $country = Country::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($country) {
            if (! $country->is_active) {
                $country->is_active = true;
                $country->save();
            }

            return self::okCountry($country);
        }

        if ($code === '') {
            return self::fail('Enter a short country code, e.g. AE.');
        }

        if (strlen($code) > 20) {
            return self::fail('Country code is too long.');
        }

        $codeTaken = Country::query()->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->exists();

        if ($codeTaken) {
            return self::fail('That country code is already used.');
        }

        $country = Country::query()->create([
            'name' => $name,
            'code' => $code,
            'is_active' => true,
        ]);

        return self::okCountry($country);
    }

    private static function addCareOff(User $user, string $name): array
    {
        if (! self::canAddFromClientForm($user) && ! $user->canManage('operations', 'care_offs')) {
            return self::fail('You cannot add a care off.');
        }

        if (strlen($name) > 160) {
            return self::fail('Care Off name is too long.');
        }

        $careOff = CareOff::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($careOff) {
            if (! $careOff->is_active) {
                $careOff->is_active = true;
                $careOff->save();
            }

            return self::ok($careOff->id, $careOff->name);
        }

        $careOff = CareOff::query()->create([
            'name' => $name,
            'is_active' => true,
        ]);

        return self::ok($careOff->id, $careOff->name);
    }

    private static function addCompany(User $user, string $name, string $countryId, string $type): array
    {
        $feature = $type === 'university' ? 'universities' : 'companies';

        if (! self::canAddFromClientForm($user) && ! $user->canManage('operations', $feature)) {
            return self::fail($type === 'university' ? 'You cannot add a university.' : 'You cannot add a company.');
        }

        if (strlen($name) > 160) {
            return self::fail('Name is too long.');
        }

        if ($countryId === '' || ! Country::query()->whereKey((int) $countryId)->exists()) {
            return self::fail('Select a country first.');
        }

        $company = Company::query()
            ->where('type', $type)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($company) {
            if (! $company->is_active) {
                $company->is_active = true;
                $company->save();
            }

            return self::ok($company->id, $company->name);
        }

        $company = Company::query()->create([
            'name' => $name,
            'type' => $type,
            'country_id' => (int) $countryId,
            'is_active' => true,
        ]);

        return self::ok($company->id, $company->name);
    }

    private static function addProcessStatus(User $user, string $name): array
    {
        if (! self::canAddFromClientForm($user) && ! $user->canManage('operations', 'process_statuses')) {
            return self::fail('You cannot add a process status.');
        }

        if (strlen($name) > 160) {
            return self::fail('Status name is too long.');
        }

        $status = ProcessStatus::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($status) {
            if (! $status->is_active) {
                $status->is_active = true;
                $status->save();
            }

            return self::ok($status->id, $status->name);
        }

        $nextOrder = ((int) ProcessStatus::query()->max('sort_order')) + 1;

        $status = ProcessStatus::query()->create([
            'name' => $name,
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        return self::ok($status->id, $status->name);
    }

    private static function addBatch(User $user, string $name): array
    {
        if (
            ! $user->canManage('clients', 'batches')
            && ! $user->canManage('clients', 'list')
            && ! $user->canManage('clients', 'create')
        ) {
            return self::fail('You cannot add a batch.');
        }

        if (strlen($name) > 40) {
            return self::fail('Batch number is too long.');
        }

        $batch = Batch::query()->whereRaw('LOWER(number) = ?', [mb_strtolower($name)])->first();

        if ($batch) {
            if (! $batch->is_active) {
                $batch->is_active = true;
                $batch->save();
            }

            return self::ok($batch->id, $batch->label());
        }

        $batch = Batch::query()->create([
            'number' => $name,
            'is_active' => true,
        ]);

        return self::ok($batch->id, $batch->label());
    }

    private static function ok(int $id, string $name): array
    {
        return [
            'ok' => true,
            'id' => (string) $id,
            'name' => $name,
        ];
    }

    private static function okCountry(Country $country): array
    {
        return [
            'ok' => true,
            'id' => (string) $country->id,
            'name' => $country->name,
            'code' => (string) $country->code,
            'flag' => $country->flagUrl(),
            'active' => (bool) $country->is_active,
        ];
    }

    private static function fail(string $error): array
    {
        return [
            'ok' => false,
            'error' => $error,
        ];
    }
}
