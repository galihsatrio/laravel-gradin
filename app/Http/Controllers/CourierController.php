<?php

namespace App\Http\Controllers;

use App\Models\Courier;
use Illuminate\Http\Request;

class CourierController extends Controller
{
    public function index(Request $request)
    {
        $query = Courier::query();

        if ($request->has('search')) {
            $searchTerms = array_filter(explode(' ', $request->query('search')));
            foreach ($searchTerms as $term) {
                $query->where('name', 'like', '%' . $term . '%');
            }
        }

        if ($request->has('level')) {
            $levels = explode(',', $request->query('level'));
            $query->whereIn('level', $levels);
        }

        if ($request->query('sort_by') === 'created_at') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('name', 'asc');
        }

        return response()->json($query->paginate(15));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'level' => 'required|integer|between:1,5',
        ]);

        $courier = Courier::create($validated);

        return response()->json($courier, 201);
    }

    public function show(Courier $courier)
    {
        return response()->json($courier);
    }

    public function update(Request $request, Courier $courier)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'level' => 'sometimes|required|integer|between:1,5',
        ]);

        $courier->update($validated);

        return response()->json($courier);
    }

    public function destroy(Courier $courier)
    {
        $courier->delete();

        return response()->json(null, 204);
    }
}
