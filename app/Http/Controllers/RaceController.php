<?php

namespace App\Http\Controllers;

use App\Http\Requests\RaceRequest;
use App\Models\Race;
use Illuminate\Support\Facades\Auth;

class RaceController extends Controller
{
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $statusOptions = Race::statusOptions();
        $commonDistances = Race::commonDistances();

        return view('races.create', compact('statusOptions', 'commonDistances'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RaceRequest $request)
    {
        Race::create([...$request->validated(), 'user_id' => Auth::id()]);

        return redirect(businessRoute('metas.index'))->with('success', 'Carrera creada exitosamente!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Race $race)
    {
        // Verificar ownership
        if ($race->user_id !== Auth::id()) {
            abort(403, 'No autorizado');
        }

        $statusOptions = Race::statusOptions();
        $commonDistances = Race::commonDistances();

        return view('races.edit', compact('race', 'statusOptions', 'commonDistances'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RaceRequest $request, Race $race)
    {
        $race->update($request->validated());

        return redirect(businessRoute('metas.index'))->with('success', 'Carrera actualizada exitosamente!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Race $race)
    {
        // Verificar ownership
        if ($race->user_id !== Auth::id()) {
            abort(403, 'No autorizado');
        }

        $race->delete();

        return redirect(businessRoute('metas.index'))->with('success', 'Carrera eliminada exitosamente!');
    }
}
