<?php

declare(strict_types=1);

// loan model
final class Loan extends Model
{
    // list loans with status
    public function all(): array
    {
        return $this->run(
            "SELECT loans.*, guitars.name AS guitar_name, guitars.brand AS guitar_brand,
                    customers.name AS customer_name,
                    CASE WHEN return_date IS NOT NULL THEN 'Returned'
                         WHEN due_date < ? THEN 'Overdue'
                         ELSE 'Active' END AS status
             FROM loans JOIN guitars ON guitars.id = loans.guitar_id
             JOIN customers ON customers.id = loans.customer_id
             ORDER BY loans.id DESC",
            [date('Y-m-d')]
        )->fetchAll();
    }

    // find loan by id
    public function find(int $id): array
    {
        return $this->one('SELECT * FROM loans WHERE id = ?', [$id]);
    }

    // save loan data
    public function save(array $data, ?int $id): void
    {
        // validate loan fields
        $guitarId = $this->integer($data['guitar_id'] ?? '', 'Guitar', 1);
        $customerId = $this->integer($data['customer_id'] ?? '', 'Customer', 1);
        $loanDate = $this->date($data['loan_date'] ?? '', 'Loan date');
        $dueDate = $this->date($data['due_date'] ?? '', 'Due date');
        $returned = trim($data['return_date'] ?? '');
        $returnDate = $returned === '' ? null : $this->date($returned, 'Return date');
        if ($dueDate < $loanDate || ($returnDate !== null && $returnDate < $loanDate)) {
            throw new DomainException('The due date and return date must be on or after the loan date.');
        }
        $cost = trim($data['total_cost'] ?? '');
        if ($cost !== '') {
            $this->money($cost, 'Total cost');
        }

        $this->transaction(function () use ($id, $guitarId, $customerId, $loanDate, $dueDate, $returnDate, $cost): void {
            // release previous reservation
            if ($id !== null) {
                $previous = $this->lockedLoan($id);
                $previousReservation = $previous['return_date'] === null ? (int) $previous['guitar_id'] : null;
            } else {
                $previousReservation = null;
            }
            $reservation = $returnDate === null ? $guitarId : null;
            if ($previousReservation !== $reservation) {
                $this->changeReservation($previousReservation, $reservation);
            }

            // calculate total cost
            $total = $cost;
            if ($total === '') {
                $guitar = $this->one('SELECT daily_rate FROM guitars WHERE id = ?', [$guitarId]);
                $days = max(1, (new DateTimeImmutable($loanDate))->diff(new DateTimeImmutable($dueDate))->days);
                $total = $this->money(number_format($days * (float) $guitar['daily_rate'], 2, '.', ''), 'Total cost');
            }

            // insert or update loan
            $fields = [$guitarId, $customerId, $loanDate, $dueDate, $returnDate, $total];
            if ($id === null) {
                $this->run(
                    'INSERT INTO loans (guitar_id, customer_id, loan_date, due_date, return_date, total_cost)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    $fields
                );
            } else {
                $this->change(
                    'UPDATE loans SET guitar_id = ?, customer_id = ?, loan_date = ?, due_date = ?,
                     return_date = ?, total_cost = ? WHERE id = ?',
                    [...$fields, $id]
                );
            }
        });
    }

    // return loan and restore stock
    public function returnLoan(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $loan = $this->lockedLoan($id);
            $today = date('Y-m-d');
            if ($loan['return_date'] !== null || $today < $loan['loan_date']) {
                throw new DomainException('Only a started loan that is still open can be returned today.');
            }

            $this->changeReservation((int) $loan['guitar_id'], null);
            $this->change('UPDATE loans SET return_date = ? WHERE id = ?', [$today, $id]);
        });
    }

    // delete loan and restore stock
    public function delete(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $loan = $this->lockedLoan($id);
            if ($loan['return_date'] === null) {
                $this->changeReservation((int) $loan['guitar_id'], null);
            }
            $this->change('DELETE FROM loans WHERE id = ?', [$id]);
        });
    }

    // fetch loan with row lock
    private function lockedLoan(int $id): array
    {
        return $this->one('SELECT * FROM loans WHERE id = ? FOR UPDATE', [$id]);
    }

    // apply available stock changes
    private function changeReservation(?int $release, ?int $reserve): void
    {
        $changes = [];
        if ($release !== null) {
            $changes[$release] = 1;
        }
        if ($reserve !== null) {
            $changes[$reserve] = -1;
        }
        // Take guitar locks in ID order when a loan switches instruments.
        ksort($changes);
        // update each guitar stock
        foreach ($changes as $guitarId => $delta) {
            $changed = $this->run(
                'UPDATE guitars SET available_stock = available_stock + ?
                 WHERE id = ? AND (available_stock > 0 OR ? = 1)',
                [$delta, $guitarId, $delta]
            );
            if ($changed->rowCount() === 0) {
                throw new DomainException('The selected guitar has no available stock.');
            }
        }
    }

    // validate date format
    private function date(string $value, string $label): string
    {
        $parts = explode('-', $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
            || (int) $parts[0] < 1000
            || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            throw new DomainException("$label must be a valid date.");
        }
        return $value;
    }
}
