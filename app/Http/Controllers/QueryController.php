<?php

namespace App\Http\Controllers;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\KnowledgeException;
use Illuminate\Http\Request;

class QueryController extends Controller
{
    public const EXAMPLES = [
        'Drinks cheaper than Rp 15.000' => '(?drink rdf:type :Drink) (?drink :itemPrice ?price) lessThan(?price 15000)',
        'What can Sari order right now?' => '(:Sari :canOrder ?item) (?item :itemPrice ?price)',
        'Items that are running low' => '(?item rdf:type :LowStockItem) (?item :stockQuantity ?left)',
        'Who cannot afford the most expensive dish?' => '(?student rdf:type :Student) (?student :hasMoney ?w) (?w :amount ?balance) (:Nasi_Rames :itemPrice ?price) lessThan(?balance ?price)',
        'Everything the reasoner knows about noodles' => '(?item rdf:type :NoodleDish) (?item rdf:type ?class)',
        'Meals (food + drink) under Rp 30.000' => '(?f rdf:type :Food) (?d rdf:type :Drink) (?f :itemPrice ?pf) (?d :itemPrice ?pd) sum(?pf ?pd ?total) lessThanOrEqual(?total 30000)',
    ];

    public function index(Request $request, KnowledgeBase $kb)
    {
        $g = $kb->graph();
        $query = trim((string) $request->query('q', ''));
        $includeInferred = ! $request->has('q') || $request->boolean('inferred');
        $result = null;
        $error = null;
        $withoutInferred = null;

        if ($query !== '') {
            try {
                $result = $g->query($query, $includeInferred);
                if ($includeInferred) {
                    $withoutInferred = count($g->query($query, false)['rows']);
                }
            } catch (KnowledgeException $e) {
                $error = $e->getMessage();
            }
        }

        return view('query', [
            'g' => $g,
            'query' => $query,
            'includeInferred' => $includeInferred,
            'result' => $result,
            'error' => $error,
            'withoutInferred' => $withoutInferred,
            'examples' => self::EXAMPLES,
        ]);
    }
}
