<?php
// app/Http/Controllers/Api/UserController.php
namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Display the authenticated user's profile.
     */
    public function profile()
    {
        try {
            $user = Auth::user()->load(['userAnswers.question.theme.level']);
            
            // Calculer les statistiques
            $totalAnswers = $user->userAnswers->count();
            $correctAnswers = $user->userAnswers->where('is_correct', true)->count();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user,
                    'stats' => [
                        'total_answers' => $totalAnswers,
                        'correct_answers' => $correctAnswers,
                        'success_rate' => $totalAnswers > 0 ? round(($correctAnswers / $totalAnswers) * 100, 2) : 0,
                        'points_accumulated' => $user->points_accumulated
                    ]
                ],
                'message' => 'User profile retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user profile: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the authenticated user's profile.
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = auth()->user();
            $user->update($request->validated());
            
            return response()->json([
                'success' => true,
                'data' => $user,
                'message' => 'Profile updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's ranking and leaderboard
     */
    public function leaderboard(Request $request)
    {
        try {
            $limit = $request->get('limit', 10);
            $currentUser = auth()->user();
            
            // Classement général
            $leaderboard = User::orderBy('points_accumulated', 'desc')
                ->limit($limit)
                ->get(['id', 'name', 'email', 'points_accumulated']);
            
            // Position de l'utilisateur actuel
            $userRank = User::where('points_accumulated', '>', $currentUser->points_accumulated)
                ->count() + 1;
            
            // Statistiques de l'utilisateur
            $userStats = [
                'rank' => $userRank,
                'total_users' => User::count(),
                'points_accumulated' => $currentUser->points_accumulated
            ];
            
            return response()->json([
                'success' => true,
                'data' => [
                    'leaderboard' => $leaderboard,
                    'user_stats' => $userStats
                ],
                'message' => 'Leaderboard retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve leaderboard: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset user's progress (admin only or for testing)
     */
    public function resetProgress()
    {
        try {
            $user = auth()->user();
            
            // Supprimer toutes les réponses de l'utilisateur
            $user->userAnswers()->delete();
            
            // Réinitialiser les points
            $user->update(['points_accumulated' => 0]);
            
            return response()->json([
                'success' => true,
                'message' => 'User progress reset successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reset user progress: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's activity history
     */
    public function activityHistory(Request $request)
    {
        try {
            $user = Auth::user();
            $limit = $request->get('limit', 20);
            
            $activity = $user->userAnswers()
                ->with(['question.theme', 'answerOption'])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(function($answer) {
                    return [
                        'id' => $answer->id,
                        'question' => $answer->question->question_text,
                        'theme' => $answer->question->theme->title,
                        'is_correct' => $answer->is_correct,
                        'points_earned' => $answer->points_earned,
                        'answered_at' => $answer->created_at->format('Y-m-d H:i:s')
                    ];
                });
            
            return response()->json([
                'success' => true,
                'data' => $activity,
                'message' => 'Activity history retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve activity history: ' . $e->getMessage()
            ], 500);
        }
    }
}