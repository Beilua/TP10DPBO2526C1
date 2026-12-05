<?php

declare(strict_types=1);

final class CustomerViewModel extends EntityViewModel
{
    protected const ENTITY = 'customers';
    protected const LABEL = 'Customer';
    protected const TITLE = 'Customer Directory';

    protected function row(array $record): string
    {
        return $this->bind('customers-row', $record, ['actions' => $this->actions($record['id'])]);
    }

    protected function fields(array $record): string
    {
        return $this->bind('customers-fields', $record + ['name' => '', 'email' => '', 'phone' => '', 'address' => '']);
    }
}
