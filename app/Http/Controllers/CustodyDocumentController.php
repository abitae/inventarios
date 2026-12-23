<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustodyDocumentRequest;
use App\Models\Responsible;
use Inertia\Inertia;
use Inertia\Response;

class CustodyDocumentController extends Controller
{
    public function __invoke(CustodyDocumentRequest $request, Responsible $responsible): Response
    {
        return Inertia::render('print/Custody', [
            'type' => $request->validated('type'),
            'date' => now(config('app.display_timezone'))->format('d/m/Y'),
            'responsible' => $responsible->load(['branch:id,name', 'area:id,name']),
            'assets' => $responsible->assets()
                ->whereKey($request->validated('assets'))
                ->with(['branch:id,name', 'area:id,name'])
                ->orderBy('code')
                ->get(),
        ]);
    }
}
