<?php

declare(strict_types=1);

final class LoanViewModel extends EntityViewModel
{
    protected const ENTITY = 'loans';
    protected const LABEL = 'Loan';
    protected const TITLE = 'Rental Loans';

    public function __construct(private Loan $loans, private Guitar $guitars, private Customer $customers, string $token)
    {
        parent::__construct($loans, $token);
    }

    public function submit(string $action, ?int $id, array $data, array $files): string
    {
        if ($action === 'return') {
            $this->loans->returnLoan($id);
            return 'Guitar returned and stock restored.';
        }
        return parent::submit($action, $id, $data, $files);
    }

    protected function row(array $record): string
    {
        $canReturn = $record['return_date'] === null && $record['loan_date'] <= date('Y-m-d');
        $return = $canReturn
            ? $this->bind('return-action', ['id' => $record['id'], 'token' => $this->token])
            : '';

        return $this->loanRow($record, 'loans-row', ['actions' => $this->actions($record['id'], $return)]);
    }

    protected function fields(array $record): string
    {
        $guitarLabels = ['' => 'Select guitar'];
        foreach ($this->guitars->all() as $guitar) {
            $guitarLabels[$guitar['id']] = $guitar['brand'] . ' ' . $guitar['name']
                . ' (' . $guitar['available_stock'] . ' available)';
        }
        $customerLabels = ['' => 'Select customer'] + array_column($this->customers->all(), 'name', 'id');

        return $this->bind('loans-fields', $record + [
            'loan_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime('+1 day')),
            'return_date' => '',
            'total_cost' => '',
        ], [
            'guitars' => $this->options($guitarLabels, $record['guitar_id'] ?? null),
            'customers' => $this->options($customerLabels, $record['customer_id'] ?? null),
        ]);
    }
}
