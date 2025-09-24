<?php
// app/Http/Controllers/Api/ThemeController.php
namespace App\Http\Controllers\Api;

use App\Models\Theme;
use App\Models\Level;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ThemeController extends Controller
{
    /**
     * Display a listing of the themes.
     */
    public function index(Request $request)
    {
        try {
            $query = Theme::with(['level', 'questions.answerOptions']);

            if ($request->has('level_id')) {
                $query->where('level_id', $request->level_id);
            }

            $themes = $query->orderBy('title')->get();

            return response()->json([
                'success' => true,
                'data' => $themes,
                'message' => 'Thèmes récupérés avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la récupération des thèmes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created theme.
     */
    public function store(Request $request)
    {
        try {
            $theme = Theme::create([
                'level_id'=> $request->level_id,
                'title'=> $request->title,
                'description'=> $request->description,
            ]);

            return response()->json([
                'success' => true,
                'data' => $theme->load('level'),
                'message' => 'Thème créé avec succès'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la création du thème: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified theme.
     */
    public function show($id)
    {
        try {
            $theme = Theme::with(['level', 'questions.answerOptions'])->find($id);

            // Ajouter les statistiques du thème
            $user = Auth::user();
            $userAnswersCount = $theme->userAnswers()->where('user_id', $user->id)->count();
            $totalQuestions = $theme->questions()->count();

            $theme->user_progress = [
                'answered_questions' => $userAnswersCount,
                'total_questions' => $totalQuestions,
                'completion_percentage' => $totalQuestions > 0 ? round(($userAnswersCount / $totalQuestions) * 100, 2) : 0
            ];

            return response()->json([
                'success' => true,
                'data' => $theme,
                'message' => 'Thème récupéré avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Thème non trouvé'
            ], 404);
        }
    }

    /**
     * Update the specified theme.
     */
    public function update(Request $request, $id)
    {
        try {
            $theme = Theme::find($id);
            $theme->update([
                'level_id'=> $request->level_id,
                'title'=> $request->title,
                'description'=> $request->description,
            ]);

            return response()->json([
                'success' => true,
                'data' => $theme->load('level'),
                'message' => 'Thème mis à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la mise à jour du thème: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified theme.
     */
    public function destroy($id)
    {
        try {
            $theme = Theme::find($id);
            $theme->delete();

            return response()->json([
                'success' => true,
                'message' => 'Thème supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la suppression du thème: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get themes by level ID
     */
    public function getByLevel($levelId)
    {
        try {
            $level = Level::find($levelId);
            $themes = Theme::with(['questions.answerOptions'])
                ->where('level_id', $levelId)
                ->orderBy('title')
                ->get();

            // Ajouter la progression utilisateur pour chaque thème
            $user = Auth::user();
            $themes->each(function ($theme) use ($user) {
                $userAnswersCount = $theme->userAnswers()->where('user_id', $user->id)->count();
                $totalQuestions = $theme->questions()->count();

                $theme->user_progress = [
                    'answered_questions' => $userAnswersCount,
                    'total_questions' => $totalQuestions,
                    'completion_percentage' => $totalQuestions > 0 ? round(($userAnswersCount / $totalQuestions) * 100, 2) : 0,
                    'is_completed' => $userAnswersCount >= $totalQuestions && $totalQuestions > 0
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'level' => $level,
                    'themes' => $themes
                ],
                'message' => 'Thèmes par niveau récupérés avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve themes by level: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset user progress for a theme
     */
    public function resetProgress($id)
    {
        try {
            $theme = Theme::find($id);
            $user = Auth::user();

            // Supprimer toutes les réponses de l'utilisateur pour ce thème
            $theme->userAnswers()->where('user_id', $user->id)->delete();

            // Recalculer les points accumulés de l'utilisateur
            $this->recalculateUserPoints($user);

            return response()->json([
                'success' => true,
                'message' => 'La progression du thème a été réinitialisée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la réinitialisation de la progression du thème:' . $e->getMessage()
            ], 500);
        }
    }

    private function recalculateUserPoints($user)
    {
        $totalPoints = $user->userAnswers()->sum('points_earned');
        $user->update(['points_accumulated' => $totalPoints]);
    }
}
