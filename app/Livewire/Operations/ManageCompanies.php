<?php

namespace App\Livewire\Operations;

use App\Models\Company;
use App\Models\Country;
use App\Livewire\Concerns\AddsMastersFromDropdown;
use App\Support\PortalRefresh;
use App\Support\WorkspaceCountry;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ManageCompanies extends Component
{
    use AddsMastersFromDropdown;
    use WithPagination;

    protected string $paginationTheme = 'portal';

    public bool $denied = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $country_id = '';

    public bool $is_active = true;

    public string $search = '';

    public string $successMessage = '';

    public int $toastVersion = 0;

    public string $toastType = 'success';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || ! $user->canManage('operations', 'companies')) {
            $this->denied = true;
        }

        $workspaceCountry = WorkspaceCountry::id();
        if ($workspaceCountry) {
            $this->country_id = (string) $workspaceCountry;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage('companiesPage');
    }

    public function editCompany(int $id): void
    {
        if ($this->denied) {
            return;
        }

        $company = Company::query()
            ->where('type', 'employer')
            ->find($id);

        if (! $company) {
            return;
        }

        $this->editingId = $company->id;
        $this->name = $company->name;
        $this->country_id = (string) $company->country_id;
        $this->is_active = (bool) $company->is_active;
        $this->successMessage = '';
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->successMessage = '';
        $this->resetForm();
    }

    public function deleteCompany(int $id): void
    {
        if ($this->denied) {
            return;
        }

        Company::query()
            ->where('type', 'employer')
            ->whereKey($id)
            ->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->successMessage = 'Company deleted.';
        $this->dispatch('refresh-module-stats');
        $this->js(PortalRefresh::jsNotifyListsChanged());
        $this->toastType = 'danger';
        $this->toastVersion++;
    }

    public function saveCompany(): void
    {
        if ($this->denied) {
            return;
        }

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:160',
                Rule::unique('companies', 'name')
                    ->where(fn ($query) => $query->where('type', 'employer'))
                    ->ignore($this->editingId),
            ],
            'country_id' => ['required', 'exists:countries,id'],
            'is_active' => ['boolean'],
        ]);

        $data = [
            'name' => trim($this->name),
            'type' => 'employer',
            'country_id' => (int) $this->country_id,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            Company::query()
                ->where('type', 'employer')
                ->whereKey($this->editingId)
                ->update($data);
            $this->successMessage = 'Company updated.';
            $this->dispatch('refresh-module-stats');
        } else {
            Company::query()->create($data);
            $this->successMessage = 'Company added.';
            $this->dispatch('refresh-module-stats');
        }

        $this->js(PortalRefresh::jsNotifyListsChanged());
        $this->toastType = 'success';
        $this->toastVersion++;
        $this->resetForm();
    }

    public function render()
    {
        $companies = Company::query()
            ->where('type', 'employer')
            ->with('country')
            ->orderBy('name');

        WorkspaceCountry::filterCompanies($companies);

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $companies->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhereHas('country', function ($countryQuery) use ($term) {
                        $countryQuery->where('name', 'like', $term);
                    });
            });
        }

        return view('livewire.operations.manage-companies', [
            'companies' => $companies->paginate(10, ['*'], 'companiesPage'),
            'countryOptions' => Country::query()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'flag_image', 'is_active']),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->reset('name', 'country_id');
        $this->is_active = true;

        $workspaceCountry = WorkspaceCountry::id();
        if ($workspaceCountry) {
            $this->country_id = (string) $workspaceCountry;
        }

        $this->resetValidation();
        $this->dispatch('master-form-reset');
    }
}
