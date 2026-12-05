<?php

declare(strict_types=1);

// customer view model
final class CustomerViewModel extends EntityViewModel
{
    // customer page settings
    protected const ENTITY = 'customers';
    protected const LABEL = 'Customer';
    protected const TITLE = 'Customer Directory';

    // render customer row
    protected function row(array $record): string
    {
        return $this->bind('customers-row', $record, ['actions' => $this->actions($record['id'])]);
    }

    // render customer fields
    protected function fields(array $record): string
    {
        return $this->bind('customers-fields', $record + ['name' => '', 'email' => '', 'phone' => '', 'address' => '']);
    }
}
