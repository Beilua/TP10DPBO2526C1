<?php

declare(strict_types=1);

// guitar type view model
final class GuitarTypeViewModel extends EntityViewModel
{
    // guitar type page settings
    protected const ENTITY = 'types';
    protected const LABEL = 'Guitar Type';
    protected const TITLE = 'Guitar Types';

    // render guitar type row
    protected function row(array $record): string
    {
        return $this->bind('types-row', $record, ['actions' => $this->actions($record['id'])]);
    }

    // render guitar type fields
    protected function fields(array $record): string
    {
        return $this->bind('types-fields', $record + ['name' => '', 'description' => '']);
    }
}
