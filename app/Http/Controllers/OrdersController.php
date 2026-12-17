<?php

namespace App\Http\Controllers;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Vocab;
use App\Models\LedgerEntry;
use App\Models\Receipt;
use App\Services\Canteen;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    public function index(KnowledgeBase $kb)
    {
        $g = $kb->graph();
        $receipts = Receipt::with('lines')->orderByDesc('id')->get()->map(function (Receipt $r) use ($g) {
            $iri = Vocab::ns('Receipt_' . $r->code);

            return [
                'model' => $r,
                'student' => $g->label(Vocab::ns($r->student)),
                'staff' => $g->label(Vocab::ns($r->staff)),
                'lines' => $r->lines->map(fn ($l) => ['name' => $g->label(Vocab::ns($l->item)), 'qty' => $l->quantity, 'price' => $l->unit_price]),
                'iri' => $iri,
                'key' => \App\Knowledge\Triple::of($iri, Vocab::TYPE, Vocab::ns('Receipt'))->key(),
            ];
        });

        return view('orders', ['receipts' => $receipts, 'ledger' => LedgerEntry::orderByDesc('id')->limit(15)->get(), 'g' => $g]);
    }

    public function manage(Canteen $canteen)
    {
        return view('manage', ['students' => $canteen->students(), 'menu' => $canteen->menu()]);
    }

    public function topUp(Request $request, OrderService $orders)
    {
        $data = $request->validate(['student' => 'required|string', 'amount' => 'required|integer|min:1000|max:1000000']);
        $error = $orders->topUp($data['student'], (int) $data['amount']);

        return back()->with($error ? 'error' : 'success', $error ?? 'Wallet topped up.');
    }

    public function restock(Request $request, OrderService $orders)
    {
        $data = $request->validate(['item' => 'required|string', 'quantity' => 'required|integer|min:1|max:200']);
        $error = $orders->restock($data['item'], (int) $data['quantity']);

        return back()->with($error ? 'error' : 'success', $error ?? 'Stock updated.');
    }

    public function reset(OrderService $orders)
    {
        $orders->reset();

        return redirect()->route('manage')->with('success', 'All receipts, top-ups and restocks were removed. The data is back to the ontology file.');
    }
}
