<?php

declare(strict_types=1);

// customer model
final class Customer extends Model
{
    // list customers with open loan count
    public function all(): array
    {
        return $this->run(
            'SELECT customers.*, COUNT(loans.id) AS open_loans
             FROM customers LEFT JOIN loans ON loans.customer_id = customers.id AND loans.return_date IS NULL
             GROUP BY customers.id, customers.name, customers.email, customers.phone, customers.address
             ORDER BY customers.name'
        )->fetchAll();
    }

    // find customer by id
    public function find(int $id): array
    {
        return $this->one('SELECT * FROM customers WHERE id = ?', [$id]);
    }

    // save customer data
    public function save(array $data, ?int $id): void
    {
        // validate email address
        $email = $this->required($data['email'] ?? '', 'Email', 150);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('A valid email address is required.');
        }
        // build customer fields
        $fields = [
            $this->required($data['name'] ?? '', 'Name', 100),
            $email,
            $this->required($data['phone'] ?? '', 'Phone', 20),
            $this->required($data['address'] ?? '', 'Address', 2000),
        ];
        // insert or update customer
        if ($id === null) {
            $this->run('INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)', $fields);
        } else {
            $this->change(
                'UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?',
                [...$fields, $id]
            );
        }
    }

    // delete customer record
    public function delete(int $id): void
    {
        $this->change('DELETE FROM customers WHERE id = ?', [$id]);
    }
}
