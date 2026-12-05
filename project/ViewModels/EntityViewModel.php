<?php

declare(strict_types=1);

abstract class EntityViewModel extends ViewModel
{
    protected const ENTITY = '';
    protected const LABEL = '';
    protected const TITLE = '';

    public function __construct(protected Model $model, protected string $token)
    {
    }

    public function listPage(): string
    {
        $rows = '';
        $records = $this->model->all();
        foreach ($records as $record) {
            $rows .= $this->row($record);
        }
        $body = $rows === ''
            ? $this->bind('empty', ['message' => 'No records yet.'])
            : $this->bind(static::ENTITY . '-table', [], ['rows' => $rows]);

        return $this->bind('list', [
            'entity' => static::ENTITY,
            'label' => static::LABEL,
            'title' => static::TITLE,
            'count' => count($records),
        ], ['body' => $body]);
    }

    public function formPage(?int $id): string
    {
        $record = $id === null ? [] : $this->model->find($id);
        return $this->bind('form', [
            'entity' => static::ENTITY,
            'title' => static::TITLE,
            'heading' => ($id === null ? 'Add ' : 'Edit ') . static::LABEL,
            'action' => $id === null ? 'create' : 'update',
            'submit_label' => $id === null ? 'Save ' . static::LABEL : 'Save changes',
            'id' => $id,
            'token' => $this->token,
        ], ['fields' => $this->fields($record)]);
    }

    public function submit(string $action, ?int $id, array $data, array $files): string
    {
        return match ($action) {
            'create' => $this->saveRecord($data, null, $files, 'added'),
            'update' => $this->saveRecord($data, $id, $files, 'updated'),
            'delete' => $this->deleteRecord($id),
            default => throw new DomainException('Unknown action.'),
        };
    }

    protected function saveRecord(array $data, ?int $id, array $files, string $verb): string
    {
        $this->model->save($data, $id);
        return static::LABEL . " $verb.";
    }

    private function deleteRecord(int $id): string
    {
        $this->model->delete($id);
        return static::LABEL . ' deleted.';
    }

    protected function actions(int $id, string $extra = ''): string
    {
        return $this->bind('actions', [
            'id' => $id,
            'entity' => static::ENTITY,
            'token' => $this->token,
        ], ['extra' => $extra]);
    }

    protected function options(array $labels, int|string|null $selected): string
    {
        $options = '';
        foreach ($labels as $value => $label) {
            $options .= $this->bind('option', [
                'value' => $value,
                'label' => $label,
                'selection' => (string) $selected === (string) $value ? 'selected' : '',
            ]);
        }
        return $options;
    }

    abstract protected function row(array $record): string;
    abstract protected function fields(array $record): string;
}
