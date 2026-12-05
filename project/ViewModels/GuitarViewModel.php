<?php

declare(strict_types=1);

// guitar view model
final class GuitarViewModel extends EntityViewModel
{
    // guitar page settings
    protected const ENTITY = 'guitars';
    protected const LABEL = 'Guitar';
    protected const TITLE = 'Guitar Inventory';

    // store guitar and type models
    public function __construct(private Guitar $guitars, private GuitarType $types, string $token)
    {
        parent::__construct($guitars, $token);
    }

    // render guitar row
    protected function row(array $record): string
    {
        // show stock availability
        $available = (int) $record['available_stock'] > 0;
        return $this->bind('guitars-row', [
            ...$record,
            'daily_rate' => $this->currency($record['daily_rate']),
            'status' => $available ? 'Available' : 'Unavailable',
            'tone' => $available ? 'success' : 'danger',
        ], [
            'image' => $this->image($record) ?: $this->bind('no-photo'),
            'actions' => $this->actions($record['id']),
        ]);
    }

    // render guitar fields
    protected function fields(array $record): string
    {
        // build select options
        $typeLabels = array_column($this->types->all(), 'name', 'id');
        $conditions = array_combine(Guitar::CONDITIONS, Guitar::CONDITIONS);
        $image = $this->image($record);

        return $this->bind('guitars-fields', $record + ['name' => '', 'brand' => '', 'daily_rate' => '', 'stock' => '1'], [
            'types' => $this->options(['' => 'Select guitar type'] + $typeLabels, $record['type_id'] ?? null),
            'conditions' => $this->options($conditions, $record['condition_status'] ?? 'Good'),
            'image_preview' => $image === '' ? '' : $this->bind('image-preview', [], ['image' => $image]),
        ]);
    }

    // save guitar with uploaded image
    protected function saveRecord(array $data, ?int $id, array $files, string $verb): string
    {
        $this->guitars->save($data, $id, $files['image'] ?? []);
        return self::LABEL . " $verb.";
    }

    // return safe image html
    private function image(array $record): string
    {
        $path = $record['image_path'] ?? '';
        if (!preg_match('~^assets/(guitars|uploads)/[a-z0-9-]+\.(jpg|png|webp|gif)$~D', $path)
            || !is_file(__DIR__ . '/../' . $path)) {
            return '';
        }
        return $this->bind('guitar-image', ['path' => $path, 'name' => $record['name']]);
    }
}
