<?php
// app/Http/Controllers/Api/LevelController.php
namespace App\Http\Controllers\Api;

use App\Models\Level;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LevelController extends Controller
{
    /**
     * Display a listing of the levels.
     */
    public function index(Request $request)
    {
        try {
            $levels = Level::orderBy('min_score')->get();
            
            return response()->json([
                'success' => true,
                'data' => $levels,
                'message' => 'Niveaux récupérés avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la récupération des niveaux: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created level.
     */
    public function store(Request $request)
    {
        try {
            $level = Level::create([
                'title' =>$request -> title,
                'description' =>$request -> description,
                'level_max_points' =>$request -> level_max_points,
                // 'level_max_points'=> Auth::user()->points_accumulated,
                'min_score'=>$request->min_score ?? 0,
            ]);
            
            return response()->json([
                'success' => true,
                'data' => $level,
                'message' => 'Niveau créé avec succès'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la création du niveau: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified level.
     */
    public function show($id)
    {
        try {
            $level = Level::with(['themes.questions.answerOptions'])->find($id);
            
            return response()->json([
                'success' => true,
                'data' => $level,
                'message' => 'Niveau récupéré avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Niveau non trouvé'
            ], 404);
        }
    }

    /**
     * Update the specified level.
     */
    public function update(Request $request, $id)
    {
        try {
            $level = Level::find($id);
            $level->update([
                'title' =>$request -> title,
                'description' =>$request -> description,
                'level_max_points'=>$request->level_max_points,
                'min_score'=>$request->min_score,
            ]);
            
            return response()->json([
                'success' => true,
                'data' => $level,
                'message' => 'Niveau mis à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la mise à jour du niveau: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified level.
     */
    public function destroy($id)
    {
        try {
            $level = Level::find($id);
            $level->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Niveau supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la suppression du niveau: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's current level based on accumulated points
     */
    public function getUserLevel(Request $request)
    {
        try {
            $user = $request->user();
            $userPoints = $user->points_accumulated;
            
            $currentLevel = Level::where('min_score', '<=', $userPoints)
                ->orderBy('min_score', 'desc')
                ->first();
                
            $nextLevel = Level::where('min_score', '>', $userPoints)
                ->orderBy('min_score', 'asc')
                ->first();
                
            $progress = 0;
            if ($nextLevel) {
                $currentRange = $nextLevel->min_score - $currentLevel->min_score;
                $userProgress = $userPoints - $currentLevel->min_score;
                $progress = $currentRange > 0 ? ($userProgress / $currentRange) * 100 : 100;
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'current_level' => $currentLevel,
                    'next_level' => $nextLevel,
                    'progress_percentage' => round($progress, 2),
                    'points_required' => $nextLevel ? $nextLevel->min_score - $userPoints : 0
                ],
                'message' => 'Niveau d\'utilisateur récupéré avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'obtenir le niveau d\'utilisateur: ' . $e->getMessage()
            ], 500);
        }
    }
}