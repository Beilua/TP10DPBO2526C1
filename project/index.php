<?php

declare(strict_types=1);

// load database config and models
require_once __DIR__ . '/config/db.php';
foreach (['Model', 'GuitarType', 'Guitar', 'Customer', 'Loan'] as $class) {
    require_once __DIR__ . "/Models/$class.php";
}
// load view models
foreach (['ViewModel', 'EntityViewModel', 'GuitarTypeViewModel', 'GuitarViewModel', 'CustomerViewModel',
    'LoanViewModel', 'DashboardViewModel'] as $class) {
    require_once __DIR__ . "/ViewModels/$class.php";
}

// start session and csrf token
date_default_timezone_set('Asia/Jakarta');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// resolve requested page
$layout = new ViewModel();
$entity = filter_input(INPUT_GET, 'entity') ?? 'dashboard';
$title = match ($entity) {
    'dashboard' => 'Dashboard',
    'guitars' => 'Guitars',
    'types' => 'Guitar Types',
    'customers' => 'Customers',
    'loans' => 'Loans',
    default => null,
};
// show not found page
if ($title === null) {
    http_response_code(404);
    echo $layout->page('', 'Page not found', '', ['tone' => 'danger', 'message' => 'Page not found.']);
    exit;
}

try {
    // connect database and create models
    $db = connectDatabase();
    $guitars = new Guitar($db);
    $types = new GuitarType($db);
    $customers = new Customer($db);
    $loans = new Loan($db);
    $token = $_SESSION['csrf'];

    $viewModel = match ($entity) {
        'guitars' => new GuitarViewModel($guitars, $types, $token),
        'types' => new GuitarTypeViewModel($types, $token),
        'customers' => new CustomerViewModel($customers, $token),
        'loans' => new LoanViewModel($loans, $guitars, $customers, $token),
        'dashboard' => new DashboardViewModel($guitars, $customers, $loans),
    };

    // read and clear flash notice
    $notice = $_SESSION['notice'] ?? null;
    unset($_SESSION['notice']);

    // handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = filter_input(INPUT_POST, 'action');
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $target = 'index.php?entity=' . $entity;

        try {
            // validate csrf token
            $submittedToken = filter_input(INPUT_POST, 'csrf') ?? '';
            if (!is_string($submittedToken) || !hash_equals($token, $submittedToken)) {
                throw new DomainException('Your form expired. Open it again and retry.');
            }
            // validate action and record id
            if (!$viewModel instanceof EntityViewModel || !in_array($action, ['create', 'update', 'delete', 'return'], true)) {
                throw new DomainException('Unknown action.');
            }
            if ($action !== 'create' && !is_int($id)) {
                throw new DomainException('Record not found.');
            }
            // run action and store success notice
            $data = array_filter($_POST, 'is_string');
            $message = $viewModel->submit($action, is_int($id) ? $id : null, $data, $_FILES);
            $_SESSION['notice'] = ['tone' => 'success', 'message' => $message];
        } catch (DomainException $error) {
            // store error notice and return target
            $_SESSION['notice'] = ['tone' => 'danger', 'message' => $error->getMessage()];
            if ($action === 'create') {
                $target .= '&action=add';
            } elseif ($action === 'update' && is_int($id)) {
                $target .= '&action=edit&id=' . $id;
            }
        }

        // redirect after post
        header('Location: ' . $target, true, 303);
        exit;
    }

    // render requested page
    $action = filter_input(INPUT_GET, 'action') ?? 'list';
    if ($viewModel instanceof DashboardViewModel) {
        $content = $viewModel->render();
    } elseif ($action === 'add') {
        $content = $viewModel->formPage(null);
    } elseif ($action === 'edit') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_int($id)) {
            throw new DomainException('Record not found.');
        }
        $content = $viewModel->formPage($id);
    } else {
        $content = $viewModel->listPage();
    }

    echo $layout->page($entity, $title, $content, $notice);
} catch (DomainException $error) {
    // show not found page
    http_response_code(404);
    echo $layout->page($entity, $title, '', ['tone' => 'danger', 'message' => $error->getMessage()]);
} catch (PDOException $error) {
    // log error and show database message
    error_log($error->getMessage());
    http_response_code(503);
    echo $layout->page($entity, $title, '', [
        'tone' => 'danger',
        'message' => 'Database unavailable. Start MySQL and check the connection and database/rental.sql import.',
    ]);
}
