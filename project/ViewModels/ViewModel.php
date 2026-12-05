<?php

declare(strict_types=1);

class ViewModel
{
    public function page(string $entity, string $title, string $content, ?array $notice = null): string
    {
        $navigation = [];
        foreach (['dashboard', 'guitars', 'types', 'customers', 'loans'] as $item) {
            $navigation[$item . '_current'] = $entity === $item ? 'page' : 'false';
        }

        return $this->bind('layout', [
            ...$navigation,
            'title' => $title,
            'year' => date('Y'),
        ], [
            'notice' => $notice === null ? '' : $this->bind('notice', $notice),
            'content' => $content,
        ]);
    }

    protected function bind(string $view, array $values = [], array $fragments = []): string
    {
        $template = file_get_contents(__DIR__ . '/../Views/' . $view . '.html');
        if ($template === false) {
            throw new RuntimeException('View template could not be loaded.');
        }

        $bindings = [];
        foreach ($values as $name => $value) {
            $safe = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            // Prevent a submitted brace from becoming a placeholder in a later replacement.
            $bindings['{{' . $name . '}}'] = str_replace('{', '&#123;', $safe);
        }
        foreach ($fragments as $name => $html) {
            $bindings['{{' . $name . '}}'] = $html;
        }

        return str_replace(array_keys($bindings), array_values($bindings), $template);
    }

    protected function currency(string|int|float $amount): string
    {
        $number = (float) $amount;
        $decimals = floor($number) === $number ? 0 : 2;
        return 'Rp ' . number_format($number, $decimals, ',', '.');
    }

    protected function loanRow(array $loan, string $view, array $fragments = []): string
    {
        $tone = match ($loan['status']) {
            'Overdue' => 'danger',
            'Returned' => 'success',
            default => 'info',
        };

        return $this->bind($view, [
            ...$loan,
            'tone' => $tone,
            'return_date' => $loan['return_date'] ?? '—',
            'total_cost' => $this->currency($loan['total_cost']),
        ], $fragments);
    }
}
