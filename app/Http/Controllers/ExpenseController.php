<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        return view('expenses.index', ['expenses' => Expense::orderByDesc('expense_date')->orderByDesc('id')->simplePaginate(20)]);
    }

    public function create(): View
    {
        return view('expenses.form', ['expense' => new Expense]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        Expense::create($request->expenseData());

        return redirect()->route('expenses.index')->with('status', 'Despesa registrada.');
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.form', compact('expense'));
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->expenseData());

        return redirect()->route('expenses.index')->with('status', 'Despesa atualizada.');
    }
}
