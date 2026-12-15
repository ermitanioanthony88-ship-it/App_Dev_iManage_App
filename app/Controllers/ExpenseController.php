<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Security;
use App\Models\Category;
use App\Models\Expense;

final class ExpenseController extends Controller
{
    private const METHODS = ['CASH','BANK_TRANSFER','CREDIT_CARD','DEBIT_CARD','GCASH','MAYA','OTHER'];

    public function index(): void
    {
        Security::requireAuth();
        $propertyId = (int)$_SESSION['property_id'];
        $model = new Expense();
        $filters = [
            'search' => trim((string)($_GET['search'] ?? '')),
            'from' => trim((string)($_GET['from'] ?? '')),
            'to' => trim((string)($_GET['to'] ?? '')),
            'category' => trim((string)($_GET['category'] ?? '')),
        ];
        $this->view('expenses/index', [
            'title' => 'Expenses',
            'expenses' => $model->list($propertyId, $filters['search'], $filters['from'], $filters['to'], $filters['category']),
            'totals' => $model->totals($propertyId),
            'categories' => (new Category())->activeForSelect($propertyId),
            'filters' => $filters,
        ]);
    }

    public function create(): void { $this->form(null); }

    public function edit(): void
    {
        Security::requireAuth();
        $expense = (new Expense())->find((int)($_GET['id'] ?? 0), (int)$_SESSION['property_id']);
        if (!$expense) { http_response_code(404); exit('Expense not found.'); }
        $this->form($expense);
    }

    private function form(?array $expense): void
    {
        Security::requireAuth();
        $propertyId = (int)$_SESSION['property_id'];
        $categories = (new Category())->activeForSelect($propertyId);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $data = [
                'category_id' => (int)$this->input('category_id', '0'),
                'expense_title' => $this->input('expense_title'),
                'description' => $this->input('description'),
                'amount' => $this->input('amount'),
                'expense_date' => $this->input('expense_date'),
                'vendor' => $this->input('vendor'),
                'payment_method' => $this->input('payment_method', 'CASH'),
                'reference_number' => $this->input('reference_number'),
            ];
            $errors = [];
            if ($data['category_id'] < 1) $errors['category_id'] = 'Choose a category.';
            if ($data['expense_title'] === '') $errors['expense_title'] = 'Expense title is required.';
            if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) $errors['amount'] = 'Amount must be greater than zero.';
            $date = \DateTime::createFromFormat('Y-m-d', $data['expense_date']);
            if (!$date || $date->format('Y-m-d') !== $data['expense_date']) $errors['expense_date'] = 'Enter a valid expense date.';
            if (!in_array($data['payment_method'], self::METHODS, true)) $errors['payment_method'] = 'Choose a valid payment method.';

            if (!$errors) {
                try {
                    if ($expense) {
                        (new Expense())->update((int)$expense['expense_id'], $propertyId, $data);
                        $this->flash('success', 'Expense updated.');
                    } else {
                        (new Expense())->create($propertyId, (int)$_SESSION['user_id'], $data);
                        $this->flash('success', 'Expense recorded.');
                    }
                    Security::redirect('/expenses');
                } catch (\Throwable $e) {
                    error_log($e->getMessage());
                    $errors['category_id'] = 'Unable to save the expense. Check the selected category and try again.';
                }
            }
            $this->view('expenses/form', ['title' => $expense ? 'Edit expense' : 'Add expense', 'expense' => array_merge($expense ?? [], $data), 'categories' => $categories, 'fieldErrors' => $errors]);
            return;
        }
        $this->view('expenses/form', ['title' => $expense ? 'Edit expense' : 'Add expense', 'expense' => $expense ?? [], 'categories' => $categories, 'fieldErrors' => []]);
    }

    public function delete(): void
    {
        Security::requireAuth();
        Security::verifyCsrf();
        (new Expense())->delete((int)$this->input('expense_id', '0'), (int)$_SESSION['property_id']);
        $this->flash('success', 'Expense voided. The record is retained for audit purposes.');
        Security::redirect('/expenses');
    }
}
