<?php

namespace App\Livewire\Accounts;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Support\WorkspaceCountry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Livewire\Component;
use Livewire\WithPagination;

class AccountsReports extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'portal';

    public bool $denied = false;

    public string $date_from = '';

    public string $date_to = '';

    public string $payment_method_id = '';

    public string $search = '';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || (! $user->canView('accounts', 'reports') && ! $user->canManage('accounts', 'reports'))) {
            $this->denied = true;

            return;
        }

        $this->date_from = now()->startOfMonth()->toDateString();
        $this->date_to = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedDateTo(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedPaymentMethodId(): void
    {
        $this->resetPage('reportsPage');
    }

    public function render()
    {
        $totalAmount = 0.0;
        $paymentCount = 0;
        $rows = [];
        $paginator = null;
        $methods = collect();

        if (! $this->denied) {
            $methods = PaymentMethod::query()->orderBy('name')->get(['id', 'name']);

            $query = Payment::query()->with(['method', 'account']);

            $countryId = WorkspaceCountry::id();

            if ($countryId) {
                $query->whereHas('client', function ($q) use ($countryId) {
                    $q->where('country_id', $countryId);
                });
            }

            if ($this->date_from !== '') {
                $query->whereDate('paid_on', '>=', $this->date_from);
            }

            if ($this->date_to !== '') {
                $query->whereDate('paid_on', '<=', $this->date_to);
            }

            if ($this->payment_method_id !== '') {
                $query->where('payment_method_id', (int) $this->payment_method_id);
            }

            $payments = $query->get();
            $paymentCount = $payments->count();

            foreach ($payments as $payment) {
                $amount = (float) $payment->amount;
                $totalAmount += $amount;

                $methodName = $payment->method?->name ?? 'Unknown';
                $accountName = $payment->account?->label() ?? '—';
                $key = $methodName.'|'.$accountName;

                if (! isset($rows[$key])) {
                    $rows[$key] = [
                        'method' => $methodName,
                        'account' => $accountName,
                        'count' => 0,
                        'total' => 0.0,
                    ];
                }

                $rows[$key]['count']++;
                $rows[$key]['total'] += $amount;
            }

            $rows = array_values($rows);

            if (trim($this->search) !== '') {
                $needle = strtolower(trim($this->search));
                $filtered = [];

                foreach ($rows as $row) {
                    $haystack = strtolower($row['method'].' '.$row['account']);
                    if (str_contains($haystack, $needle)) {
                        $filtered[] = $row;
                    }
                }

                $rows = $filtered;
            }

            usort($rows, function ($a, $b) {
                if ($a['method'] === $b['method']) {
                    return $b['total'] <=> $a['total'];
                }

                return strcmp($a['method'], $b['method']);
            });

            $page = (int) $this->getPage('reportsPage');
            $perPage = 12;
            $allRows = collect($rows);
            $pageRows = $allRows->forPage($page, $perPage)->values();

            $paginator = new LengthAwarePaginator(
                $pageRows,
                $allRows->count(),
                $perPage,
                $page,
                [
                    'path' => Paginator::resolveCurrentPath(),
                    'pageName' => 'reportsPage',
                ]
            );

            $rows = $pageRows;
        }

        return view('livewire.accounts.accounts-reports', [
            'totalAmount' => round($totalAmount, 2),
            'paymentCount' => $paymentCount,
            'rows' => $rows,
            'paginator' => $paginator,
            'methods' => $methods,
        ]);
    }
}
