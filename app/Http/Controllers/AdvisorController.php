<?php

namespace App\Http\Controllers;

use App\Services\Canteen;
use App\Services\MealAdvisor;
use Illuminate\Http\Request;

class AdvisorController extends Controller
{
    public function index(Request $request, Canteen $canteen, MealAdvisor $advisor)
    {
        $student = $canteen->currentStudent();
        $budget = $request->filled('budget') ? (int) $request->input('budget') : null;
        $plan = $student ? $advisor->advise($student['iri'], $budget) : null;

        return view('advisor', ['student' => $student, 'plan' => $plan, 'budgetInput' => $request->input('budget')]);
    }
}
