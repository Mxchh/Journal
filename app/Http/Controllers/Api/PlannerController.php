<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Planner;
use Illuminate\Http\Request;

class PlannerController extends Controller
{
    public function index(){
        $today = now()->toDateString();
        Planner::where('user_id', auth()->id())
            ->where('is_completed', true)
            ->whereDate('date', '<', $today)
            ->update(['is_completed' => false, 'date' => $today]);

        $query = Planner::where('user_id', auth()->id());
        
        $planners = $query->get();

        return response()->json($planners, 200, [], JSON_PRETTY_PRINT);
    }

    public function store(Request $request) {
        $data = $request->validate([
            'title'=> 'required|string|max:255',
        ]);

        $data['user_id'] = auth()->id();
        // The database still stores a date for existing planner records, but the UI no longer asks for one.
        $data['date'] = now()->toDateString();
        $planner = Planner::create($data);
        return response()->json(['message' => 'Task created successfully', 'data'=> $planner], 201);
    }

    public function update(Request $request, Planner $planner) {
        $data = $request->validate([
            'title'=>'required|string|max:255',
            'is_completed'=>'sometimes|boolean',
        ]);
    if($planner->user_id !== auth()->id()) {
        abort(403);
    }

    if (($data['is_completed'] ?? false) === true || ($data['is_completed'] ?? null) === 1 || ($data['is_completed'] ?? null) === '1') {
        $data['date'] = now()->toDateString();
    }

    $planner->update($data);

    return response()->json(['message'=> 'Task edit successfully', 'data'=>$planner],201);
    }

    public function destroy(Planner $planner) {
        if($planner->user_id !== auth()->id()) {
            abort(403);
        }
        $planner->delete();
        return response()->json(['message'=>'Task deleted successfully', 'data'=>$planner],201);
    }

}
