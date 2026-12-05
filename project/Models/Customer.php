<?php

declare(strict_types=1);

final class Customer extends Model
{
    public function all(): array
    {
        return $this->run(
            'SELECT customers.*, COUNT(loans.id) AS open_loans
             FROM customers LEFT JOIN loans ON loans.customer_id = customers.id AND loans.return_date IS NULL
             GROUP BY customers.id, customers.name, customers.email, customers.phone, customers.address
             ORDER BY customers.name'
        )->fetchAll();
    }

    public function find(int $id): array
    {
        return $this->one('SELECT * FROM customers WHERE id = ?', [$id]);
    }

    public function save(array $data, ?int $id): void
    {
        $email = $this->required($data['email'] ?? '', 'Email', 150);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('A valid email address is required.');
        }
        $fields = [
            $this->required($data['name'] ?? '', 'Name', 100),
            $email,
            $this->required($data['phone'] ?? '', 'Phone', 20),
            $this->required($data['address'] ?? '', 'Address', 2000),
        ];
        if ($id === null) {
            $this->run('INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)', $fields);
        } else {
            $this->change(
                'UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?',
                [...$fields, $id]
            );
        }
    }

    public function delete(int $id): void
    {
        $this->change('DELETE FROM customers WHERE id = ?', [$id]);
    }
}
