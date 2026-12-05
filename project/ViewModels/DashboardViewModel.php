<?php

declare(strict_types=1);

// dashboard view model
final class DashboardViewModel extends ViewModel
{
    // store summary models
    public function __construct(private Guitar $guitars, private Customer $customers, private Loan $loans)
    {
    }

    // render dashboard page
    public function render(): string
    {
        // load summary data
        $guitars = $this->guitars->all();
        $loans = $this->loans->all();
        $counts = array_count_values(array_column($loans, 'status'));
        // render recent loans
        $recent = '';
        foreach (array_slice($loans, 0, 5) as $loan) {
            $recent .= $this->loanRow($loan, 'dashboard-row');
        }

        // bind dashboard template
        return $this->bind('dashboard', [
            'guitar_count' => count($guitars),
            'available' => array_sum(array_column($guitars, 'available_stock')),
            'customer_count' => count($this->customers->all()),
            'active_count' => $counts['Active'] ?? 0,
            'overdue_count' => $counts['Overdue'] ?? 0,
            'returned_count' => $counts['Returned'] ?? 0,
        ], [
            'transactions' => $recent === ''
                ? $this->bind('empty', ['message' => 'No rental transactions yet.'])
                : $this->bind('dashboard-table', [], ['rows' => $recent]),
        ]);
    }
}
