<?php

namespace App\Http\Controllers;

use App\Models\MarketSection;
use App\Models\Stall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MarketSectionController extends Controller
{
    public function index()
    {
        $sections = MarketSection::withCount('stalls')
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => [
                'section_id'   => $s->section_id,
                'name'         => $s->name,
                'rate_per_sqm' => $s->rate_per_sqm,
                'description'  => $s->description,
                'stalls_count' => $s->stalls_count,
            ]);

        return response()->json(['data' => $sections]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages());
        $section = MarketSection::create($validated);

        return response()->json(['message' => "Section {$section->name} added.", 'data' => $section], 201);
    }

    public function update(Request $request, $id)
    {
        $section = MarketSection::findOrFail($id);
        $validated = $request->validate($this->rules($section), $this->messages());

        $newRate = (float) $validated['rate_per_sqm'];
        $rateChanged = $newRate !== (float) $section->rate_per_sqm;

        $updatedStalls = DB::transaction(function () use ($section, $validated, $rateChanged, $newRate) {
            $section->update($validated);

            if (!$rateChanged) {
                return 0;
            }

            // The new rate applies to every stall in this section from the next billing on
            return Stall::where('section_id', $section->section_id)
                ->whereNotNull('area_sqm')
                ->update([
                    'rental_rate' => DB::raw('ROUND(area_sqm * ' . sprintf('%.4F', $newRate) . ', 2)'),
                ]);
        });

        $message = "Section {$section->name} updated.";
        if ($rateChanged) {
            $message .= " Rent recalculated for {$updatedStalls} stall(s). Billings already generated are not changed.";
        }

        return response()->json(['message' => $message]);
    }

    public function destroy($id)
    {
        $section = MarketSection::withCount('stalls')->findOrFail($id);

        if ($section->stalls_count > 0) {
            return response()->json([
                'message' => "Section {$section->name} still has {$section->stalls_count} stall(s). Move them to another section first.",
            ], 422);
        }

        $section->delete();
        return response()->json(['message' => 'Section deleted.']);
    }

    private function rules(?MarketSection $section = null): array
    {
        return [
            'name'         => [
                'required', 'string', 'max:50',
                Rule::unique('market_sections', 'name')->ignore($section?->section_id, 'section_id'),
            ],
            'rate_per_sqm' => 'required|numeric|min:0|max:100000',
            'description'  => 'nullable|string|max:255',
        ];
    }

    private function messages(): array
    {
        return ['name.unique' => 'A section with this name already exists.'];
    }
}