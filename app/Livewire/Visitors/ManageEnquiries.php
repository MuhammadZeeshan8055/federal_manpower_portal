<?php

namespace App\Livewire\Visitors;

use App\Models\WebsiteEnquiry;
use Livewire\Component;
use Livewire\WithPagination;

class ManageEnquiries extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'portal';

    public bool $denied = false;

    public bool $canManage = false;

    public string $search = '';

    public string $successMessage = '';

    public int $toastVersion = 0;

    public string $toastType = 'success';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || (! $user->canView('visitors', 'list') && ! $user->canManage('visitors', 'list'))) {
            $this->denied = true;

            return;
        }

        $this->canManage = $user->canManage('visitors', 'list');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('enquiriesPage');
    }

    public function markRead(int $id): void
    {
        if ($this->denied) {
            return;
        }

        $row = WebsiteEnquiry::query()->find($id);

        if (! $row) {
            return;
        }

        $row->is_read = true;
        $row->save();

        $this->dispatch('refresh-module-stats');
    }

    public function deleteEnquiry(int $id): void
    {
        if ($this->denied || ! $this->canManage) {
            return;
        }

        WebsiteEnquiry::query()->whereKey($id)->delete();

        $this->successMessage = 'Enquiry deleted.';
        $this->toastType = 'danger';
        $this->toastVersion++;
        $this->resetPage('enquiriesPage');
        $this->dispatch('refresh-module-stats');
    }

    public function render()
    {
        $query = WebsiteEnquiry::query()->orderByDesc('id');

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('enquiry_type', 'like', $term)
                    ->orWhere('message', 'like', $term);
            });
        }

        return view('livewire.visitors.manage-enquiries', [
            'enquiries' => $this->denied
                ? null
                : $query->paginate(12, ['*'], 'enquiriesPage'),
        ]);
    }
}
