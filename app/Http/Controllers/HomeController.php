<?php

namespace App\Http\Controllers;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Vocab;
use App\Services\Canteen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(KnowledgeBase $kb, Canteen $canteen)
    {
        $g = $kb->graph();
        $stats = [
            'classes' => count($g->classes()),
            'properties' => count($g->objectProperties()) + count($g->dataProperties()),
            'individuals' => count($g->individuals()),
            'asserted' => $g->store->count() - $g->store->inferredCount(),
            'inferred' => $g->store->inferredCount(),
            'rules' => count($g->rules),
            'rounds' => $g->stats['rounds'],
        ];

        return view('home', [
            'stats' => $stats,
            'byRule' => $g->stats['byRule'],
            'graph' => $g,
            'menu' => $canteen->menu(),
        ]);
    }

    public function actingAs(Request $request, Canteen $canteen): RedirectResponse
    {
        $student = $canteen->student((string) $request->input('student'));
        if ($student) {
            $request->session()->put('student', $student['local']);
        }

        return back();
    }
}
