<?php

namespace App\Http\Controllers;

use App\Http\Requests\GoalRequest;
use App\Models\Goal;
use App\Services\GoalProgressService;
use Illuminate\Support\Facades\Auth;

class GoalController extends Controller
{
    public function __construct(private GoalProgressService $goalProgressService) {}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $statusOptions = Goal::statusOptions();
        $typeOptions = Goal::typeOptions();

        return view('goals.create', compact('statusOptions', 'typeOptions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(GoalRequest $request)
    {
        $goal = Goal::create([...$request->validated(), 'user_id' => Auth::id()]);

        // Calcular progreso automáticamente
        $this->goalProgressService->updateGoalProgress($goal);

        return redirect(businessRoute('metas.index'))->with('success', 'Objetivo creado exitosamente!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Goal $goal)
    {
        // Verificar ownership
        if ($goal->user_id !== Auth::id()) {
            abort(403, 'No autorizado');
        }

        $statusOptions = Goal::statusOptions();
        $typeOptions = Goal::typeOptions();

        return view('goals.edit', compact('goal', 'statusOptions', 'typeOptions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(GoalRequest $request, Goal $goal)
    {
        $goal->update($request->validated());

        // Recalcular progreso automáticamente
        $this->goalProgressService->updateGoalProgress($goal);

        return redirect(businessRoute('metas.index'))->with('success', 'Objetivo actualizado exitosamente!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Goal $goal)
    {
        // Verificar ownership
        if ($goal->user_id !== Auth::id()) {
            abort(403, 'No autorizado');
        }

        $goal->delete();

        return redirect(businessRoute('metas.index'))->with('success', 'Objetivo eliminado exitosamente!');
    }
}
