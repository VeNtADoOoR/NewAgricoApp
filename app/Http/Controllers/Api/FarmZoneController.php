<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FarmZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Inertia\Inertia;

class FarmZoneController extends Controller
{
    /** Returns the farm only if it belongs to the signed-in user, otherwise 404. */
    private function ownedFarm($id): FarmZone
    {
        return auth()->user()->farmZones()->findOrFail($id);
    }

    public function index()
    {
        return response()->json(auth()->user()->farmZones()->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'coordinates' => 'required|array|min:1',
            'coordinates.*' => 'required|array|min:4|max:500',
            'coordinates.*.*' => 'required|array|size:2',
            'coordinates.*.*.*' => 'required|numeric|between:-180,180',
            'farm_name' => 'required|string|max:255',
            'farm_area' => 'required|numeric|min:0',
        ]);

        $farmZone = auth()->user()->farmZones()->create($data);

        return response()->json(['success' => true, 'farmZone' => $farmZone]);
    }

    public function show($id)
    {
        return response()->json($this->ownedFarm($id));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate(['farm_name' => 'required|string|max:255']);
        $this->ownedFarm($id)->update($data);

        return response()->json(['message' => 'Farm zone updated successfully!']);
    }

    public function destroy($id)
    {
        $this->ownedFarm($id)->delete();

        return response()->json(['message' => 'Farm zone deleted successfully!']);
    }

    public function viewFarm($id)
    {
        return Inertia::render('FarmView', ['farm' => $this->ownedFarm($id)]);
    }

    public function compareFarm($id)
    {
        return Inertia::render('FarmCompare', ['farm' => $this->ownedFarm($id)]);
    }

    public function getFarmZoneCoordinates($id)
    {
        return response()->json(['coordinates' => $this->ownedFarm($id)->coordinates]);
    }

    public function calculateNDVI($id) { return $this->current($id, 'ndvi'); }
    public function calculateEVI($id) { return $this->current($id, 'evi'); }
    public function calculateNDII($id) { return $this->current($id, 'ndii'); }

    public function compareNDVI(Request $request, $id) { return $this->compare($request, $id, 'ndvi'); }
    public function compareEVI(Request $request, $id) { return $this->compare($request, $id, 'evi'); }
    public function compareNDII(Request $request, $id) { return $this->compare($request, $id, 'ndii'); }

    private function current($id, string $index)
    {
        $result = $this->runScript($this->ownedFarm($id), $index);

        if (!isset($result['tile_url'])) {
            return $this->scriptError($result, strtoupper($index) . ' calculation failed');
        }

        return response()->json([
            'tileUrl' => $result['tile_url'],
            "avg_{$index}_value" => $result['avg_value'],
        ]);
    }

    private function compare(Request $request, $id, string $index)
    {
        $dates = $request->validate([
            'date1' => 'required|date_format:Y-m-d',
            'date2' => 'required|date_format:Y-m-d',
        ]);

        $result = $this->runScript($this->ownedFarm($id), $index, [$dates['date1'], $dates['date2']]);

        if (!isset($result['tile_url_date1'], $result['tile_url_date2'])) {
            return $this->scriptError($result, strtoupper($index) . ' comparison failed');
        }

        return response()->json([
            'tileUrlDate1' => $result['tile_url_date1'],
            'tileUrlDate2' => $result['tile_url_date2'],
        ]);
    }

    /** Only the "no clear image" message is meant for users; other details stay in the log. */
    private function scriptError(?array $result, string $fallback)
    {
        $error = $result['error'] ?? '';

        return str_starts_with($error, 'No clear image')
            ? response()->json(['error' => $error], 422)
            : response()->json(['error' => $fallback], 500);
    }

    /** Arguments are passed as an array, so no shell ever interprets them. */
    private function runScript(FarmZone $farm, string $index, array $dates = []): ?array
    {
        // getenv() is passed explicitly because on Windows, under `php artisan serve`,
        // Symfony Process otherwise drops system variables such as PATH and SYSTEMROOT.
        $process = Process::timeout(90)
            ->env(array_filter([
                ...getenv(),
                'GEE_PROJECT' => config('services.gee.project'),
                'GEE_SERVICE_ACCOUNT' => config('services.gee.service_account'),
                'GEE_KEY_FILE' => config('services.gee.key_file'),
            ]))
            ->run([
                config('services.gee.python'),
                resource_path('scripts/indices.py'),
                $index,
                json_encode($farm->coordinates),
                ...$dates,
            ]);

        if ($process->failed()) {
            report(new \RuntimeException('Earth Engine script failed: ' . $process->output() . $process->errorOutput()));
        }

        return json_decode($process->output(), true);
    }
}
