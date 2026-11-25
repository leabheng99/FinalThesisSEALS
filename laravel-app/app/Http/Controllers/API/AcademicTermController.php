<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicTerm\SaveAcademicTermRequest;
use App\Http\Resources\AcademicTermResource;
use App\Models\AcademicTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTermController extends Controller
{
    public function getTerms(Request $request)
    {
        $request->validate([
            'keyword' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,inactive',
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ]);

        $terms = AcademicTerm::query()
            ->withCount('classes')
            ->search($request->input('keyword'))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('start_date')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'terms' => AcademicTermResource::collection($terms),
            'meta' => $this->paginationMeta($terms),
        ], 200);
    }

    public function getTermOptions()
    {
        return response([
            'terms' => AcademicTermResource::collection(AcademicTerm::query()->orderByDesc('start_date')->get()),
        ], 200);
    }

    public function createTerm(SaveAcademicTermRequest $request)
    {
        $term = DB::transaction(fn () => AcademicTerm::create($request->validated()));

        return response(['message' => 'Academic term created.', 'term' => new AcademicTermResource($term)], 201);
    }

    public function updateTerm(SaveAcademicTermRequest $request, int $id)
    {
        $term = AcademicTerm::findOrFail($id);
        $data = $request->validated();

        DB::transaction(function () use ($term, $data) {
            // Existing classes must still fit inside the term
            $outside = $term->classes()
                ->where(fn ($q) => $q->where('start_date', '<', $data['start_date'])->orWhere('end_date', '>', $data['end_date']))
                ->count();
            if ($outside > 0) {
                throw ValidationException::withMessages([
                    'start_date' => "{$outside} class(es) of this term fall outside the new dates. Adjust those classes first.",
                ]);
            }
            $term->update($data);
        });

        return response(['message' => 'Academic term updated.', 'term' => new AcademicTermResource($term->loadCount('classes'))], 200);
    }

    public function deleteTerm(int $id)
    {
        return DB::transaction(function () use ($id) {
            $term = AcademicTerm::lockForUpdate()->findOrFail($id);
            $count = $term->classes()->count();
            if ($count > 0) {
                return response(['message' => "Cannot delete this term because it has {$count} class(es). Deactivate it instead."], 409);
            }
            $term->delete();

            return response(['message' => 'Academic term deleted.'], 200);
        });
    }
}
