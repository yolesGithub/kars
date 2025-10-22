<?php

namespace App\Http\Controllers;

use App\Models\Ninja;
use App\Models\Dojo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;


class NinjaController extends Controller
{
    public function index() {
      // route --> /ninjas/ 
      $ninjas = Ninja::with('dojo')->orderBy('created_at', 'desc')->paginate(10);

      return view('ninjas.index', ['ninjas' => $ninjas]);
    }

    public function create() {
      $dojos = Dojo::all();
      return view('ninjas.create', ['dojos' => $dojos]);
    }

    public function store(Request $request) {
      $data = $request->validate([
        'name' => 'required|string|max:255',
        'skill' => 'required|numeric', // interpreted as price
        'bio' => 'required|string',
        'dojo_id' => 'required|exists:dojos,id',
        'image' => 'nullable|image|max:2048'
      ]);

      // handle image upload
      if ($request->hasFile('image')) {
        $path = $request->file('image')->store('images', 'public');
        $data['image'] = $path;
      }

      Ninja::create($data);

      return redirect()->route('ninjas.index')->with('success', 'Listing Created!');
    }

    public function show(Ninja $ninja) {
      $ninja->load('dojo');
      return view('ninjas.show', ['ninja' => $ninja]);
    }

    public function destroy(Ninja $ninja) {
      // delete associated image from storage if exists
      if ($ninja->image && Storage::disk('public')->exists($ninja->image)) {
          Storage::disk('public')->delete($ninja->image);
      }
      $ninja->delete();

      return redirect()->route('ninjas.index')->with('success', 'Listing Deleted!');
    }
}
