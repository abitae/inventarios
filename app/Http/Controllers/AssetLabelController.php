<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetLabelController extends Controller
{
    private const PER_PAGE = 60;

    public function __invoke(Request $request, QrCode $qrCode): Response
    {
        $labels = Asset::query()
            ->filter($request->only(AssetController::FILTERS))
            ->when($request->filled('asset'), fn ($query) => $query->whereKey($request->integer('asset')))
            ->orderBy('code')
            ->paginate(self::PER_PAGE, ['id', 'code', 'name'])
            ->withQueryString()
            ->through(fn (Asset $asset): array => [
                'id' => $asset->id,
                'code' => $asset->code,
                'name' => $asset->name,
                'qr' => $qrCode->svg(route('assets.show', $asset)),
            ]);

        return Inertia::render('print/Labels', ['labels' => $labels]);
    }
}
