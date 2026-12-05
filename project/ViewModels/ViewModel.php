<?php

declare(strict_types=1);

// base view model
class ViewModel
{
    // render page layout
    public function page(string $entity, string $title, string $content, ?array $notice = null): string
    {
        // build navigation state
        $navigation = [];
        foreach (['dashboard', 'guitars', 'types', 'customers', 'loans'] as $item) {
            $navigation[$item . '_current'] = $entity === $item ? 'page' : 'false';
        }

        // render layout with notice and content
        return $this->bind('layout', [
            ...$navigation,
            'title' => $title,
            'year' => date('Y'),
        ], [
            'notice' => $notice === null ? '' : $this->bind('notice', $notice),
            'content' => $content,
        ]);
    }

    // bind values into template
    protected function bind(string $view, array $values = [], array $fragments = []): string
    {
        // load template file
        $template = file_get_contents(__DIR__ . '/../Views/' . $view . '.html');
        if ($template === false) {
            throw new RuntimeException('View template could not be loaded.');
        }

        // prepare escaped bindings
        $bindings = [];
        foreach ($values as $name => $value) {
            $safe = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            // Prevent a submitted brace from becoming a placeholder in a later replacement.
            $bindings['{{' . $name . '}}'] = str_replace('{', '&#123;', $safe);
        }
        // insert html fragments
        foreach ($fragments as $name => $html) {
            $bindings['{{' . $name . '}}'] = $html;
        }

        // replace all placeholders
        return str_replace(array_keys($bindings), array_values($bindings), $template);
    }

    // format rupiah amount
    protected function currency(string|int|float $amount): string
    {
        $number = (float) $amount;
        $decimals = floor($number) === $number ? 0 : 2;
        return 'Rp ' . number_format($number, $decimals, ',', '.');
    }

    // render loan row
    protected function loanRow(array $loan, string $view, array $fragments = []): string
    {
        // choose status color
        $tone = match ($loan['status']) {
            'Overdue' => 'danger',
            'Returned' => 'success',
            default => 'info',
        };

        // bind loan row template
        return $this->bind($view, [
            ...$loan,
            'tone' => $tone,
            'return_date' => $loan['return_date'] ?? '—',
            'total_cost' => $this->currency($loan['total_cost']),
        ], $fragments);
    }
}
