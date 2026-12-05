<?php

declare(strict_types=1);

final class GuitarTypeViewModel extends EntityViewModel
{
    protected const ENTITY = 'types';
    protected const LABEL = 'Guitar Type';
    protected const TITLE = 'Guitar Types';

    protected function row(array $record): string
    {
        return $this->bind('types-row', $record, ['actions' => $this->actions($record['id'])]);
    }

    protected function fields(array $record): string
    {
        return $this->bind('types-fields', $record + ['name' => '', 'description' => '']);
    }
}
