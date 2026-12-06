<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Security;
use App\Models\Category;

final class CategoryController extends Controller
{
    public function index(): void
    {
        Security::requireAuth();
        $model = new Category();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $action = $this->input('action');
            $id = (int)$this->input('category_id', '0');
            $name = $this->input('category_name');
            $description = $this->input('description');

            try {
                if ($action === 'create' && $name !== '') {
                    $model->create((int)$_SESSION['property_id'], $name, $description);
                    $this->flash('success', 'Category created.');
                } elseif ($action === 'update' && $id > 0 && $name !== '') {
                    $model->update($id, (int)$_SESSION['property_id'], $name, $description, isset($_POST['is_active']) ? 1 : 0);
                    $this->flash('success', 'Category updated.');
                } elseif ($action === 'delete' && $id > 0) {
                    $ok = $model->delete($id, (int)$_SESSION['property_id']);
                    $this->flash($ok ? 'success' : 'error', $ok ? 'Category deleted.' : 'This category is in use. Deactivate it instead.');
                }
            } catch (\PDOException $e) {
                $this->flash('error', $e->getCode() === '23000' ? 'A category with that name already exists.' : 'Could not save category.');
            }
            Security::redirect('/categories');
        }
        $this->view('categories/index', ['title' => 'Expense categories', 'categories' => $model->all((int)$_SESSION['property_id'])]);
    }
}
