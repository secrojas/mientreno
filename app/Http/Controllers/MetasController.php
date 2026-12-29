<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MetasController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('metas.index', [
            'upcomingRaces' => $user->races()->upcoming()->get(),
            'pastRaces' => $user->races()->past()->paginate(10, ['*'], 'carreras'),
            'goals' => $user->goals()->orderBy('status')->orderBy('target_date')->paginate(10, ['*'], 'constancia'),
        ]);
    }

    public function redirect(Request $request): RedirectResponse
    {
        $business = $request->route('business');

        return $business
            ? redirect()->route('business.metas.index', ['business' => $business])
            : redirect()->route('metas.index');
    }
}
