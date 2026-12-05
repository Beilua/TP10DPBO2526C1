<?php

declare(strict_types=1);

// base entity view model
abstract class EntityViewModel extends ViewModel
{
    // entity page settings
    protected const ENTITY = '';
    protected const LABEL = '';
    protected const TITLE = '';

    // store model and csrf token
    public function __construct(protected Model $model, protected string $token)
    {
    }

    // render record list page
    public function listPage(): string
    {
        // render all rows
        $rows = '';
        $records = $this->model->all();
        foreach ($records as $record) {
            $rows .= $this->row($record);
        }
        // render table or empty state
        $body = $rows === ''
            ? $this->bind('empty', ['message' => 'No records yet.'])
            : $this->bind(static::ENTITY . '-table', [], ['rows' => $rows]);

        // render list page
        return $this->bind('list', [
            'entity' => static::ENTITY,
            'label' => static::LABEL,
            'title' => static::TITLE,
            'count' => count($records),
        ], ['body' => $body]);
    }

    // render add or edit form
    public function formPage(?int $id): string
    {
        // load record for editing
        $record = $id === null ? [] : $this->model->find($id);
        // render form page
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

    // route submitted action
    public function submit(string $action, ?int $id, array $data, array $files): string
    {
        return match ($action) {
            'create' => $this->saveRecord($data, null, $files, 'added'),
            'update' => $this->saveRecord($data, $id, $files, 'updated'),
            'delete' => $this->deleteRecord($id),
            default => throw new DomainException('Unknown action.'),
        };
    }

    // save record and return message
    protected function saveRecord(array $data, ?int $id, array $files, string $verb): string
    {
        $this->model->save($data, $id);
        return static::LABEL . " $verb.";
    }

    // delete record and return message
    private function deleteRecord(int $id): string
    {
        $this->model->delete($id);
        return static::LABEL . ' deleted.';
    }

    // render row actions
    protected function actions(int $id, string $extra = ''): string
    {
        return $this->bind('actions', [
            'id' => $id,
            'entity' => static::ENTITY,
            'token' => $this->token,
        ], ['extra' => $extra]);
    }

    // build select options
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

    // required row and field renderers
    abstract protected function row(array $record): string;
    abstract protected function fields(array $record): string;
}
