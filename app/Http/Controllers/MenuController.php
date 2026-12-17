<?php

namespace App\Http\Controllers;

use App\Services\Canteen;
use App\Services\OrderService;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request, Canteen $canteen)
    {
        $student = $canteen->currentStudent();
        $menu = $canteen->menu($student['iri'] ?? null);

        return view('menu', [
            'menu' => $menu,
            'student' => $student,
            'staff' => $canteen->staff(),
            'maxQuantity' => config('knowledge.max_quantity_per_item'),
        ]);
    }

    public function order(Request $request, OrderService $orders, Canteen $canteen)
    {
        $data = $request->validate([
            'student' => 'required|string',
            'staff' => 'required|string',
            'qty' => 'array',
            'qty.*' => 'nullable|integer|min:0|max:99',
        ]);

        $result = $orders->place($data['student'], $data['staff'], $data['qty'] ?? []);
        if (! $result['ok']) {
            return back()->withInput()->with('order_errors', $result['errors']);
        }

        return redirect()->route('orders')->with('success', 'Order placed: receipt ' . $result['receipt']->code . ' for ' . Canteen::idr($result['receipt']->total) . '.');
    }
}
