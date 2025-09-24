<?php
// app/Http/Controllers/Api/UserAnswerController.php
namespace App\Http\Controllers\Api;

use App\Models\UserAnswer;
use App\Models\Question;
use App\Models\AnswerOption;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserAnswerController extends Controller
{
    /**
     * Display a listing of the user answers.
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $query = UserAnswer::with(['question.theme.level', 'answerOption'])
                ->where('user_id', $user->id);
            
            if ($request->has('theme_id')) {
                $query->whereHas('question', function($q) use ($request) {
                    $q->where('theme_id', $request->theme_id);
                });
            }
            
            $userAnswers = $query->orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'data' => $userAnswers,
                'message' => 'Réponses des utilisateurs récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la récupération des réponses des utilisateurs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created user answer.
     */
    public function store(Request $request)
    {
        try {
            $user = Auth::user();
            $question = Question::with(['theme.level'])->find($request->question_id);
            $answerOption = AnswerOption::find($request->answer_option_id);
            
            // Vérifier si l'utilisateur a déjà répondu à cette question
            $existingAnswer = UserAnswer::where('user_id', $user->id)
                ->where('question_id', $request->question_id)
                ->first();
                
            if ($existingAnswer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous avez déjà répondu à cette question'
                ], 400);
            }
            
            // Vérifier si la réponse est correcte
            $isCorrect = $answerOption->is_correct;
            $pointsEarned = $isCorrect ? $question->question_points : 0;
            
            // Créer la réponse utilisateur
            $userAnswer = UserAnswer::create([
                'user_id' => $user->id,
                'question_id' => $request->question_id,
                'answer_option_id' => $request->answer_option_id,
                'is_correct' => $isCorrect,
                'points_earned' => $pointsEarned
            ]);
            
            // Mettre à jour les points accumulés de l'utilisateur
            $this->updateUserPoints($user, $pointsEarned);
            
            return response()->json([
                'success' => true,
                'data' => $userAnswer->load(['question', 'answerOption']),
                'message' => $isCorrect ? " Bonne réponse ! " : " Mauvaise réponse ! ",
                'is_correct' => $isCorrect,
                'points_earned' => $pointsEarned,
                'explanation' => $question->explanation // Si vous avez ce champ
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de l\'envoi de la réponse : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified user answer.
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            $userAnswer = UserAnswer::with(['question.theme.level', 'answerOption'])
                ->where('user_id', $user->id)
                ->find($id);
            
            return response()->json([
                'success' => true,
                'data' => $userAnswer,
                'message' => 'Réponse de l\'utilisateur récupérée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User answer not found'
            ], 404);
        }
    }

    /**
     * Submit quiz answers in batch
     */
    public function submitQuiz(Request $request)
    {
        try {
            $request->validate([
                'answers' => 'required|array',
                'answers.*.question_id' => 'required|exists:questions,id',
                'answers.*.answer_option_id' => 'required|exists:answer_options,id'
            ]);
            
            $user = Auth::user();
            $results = [];
            $totalPoints = 0;
            $correctAnswers = 0;
            
            foreach ($request->answers as $answerData) {
                $question = Question::find($answerData['question_id']);
                $answerOption = AnswerOption::find($answerData['answer_option_id']);
                
                if (!$question || !$answerOption) {
                    continue;
                }
                
                // Vérifier si déjà répondu
                $existingAnswer = UserAnswer::where('user_id', $user->id)
                    ->where('question_id', $question->id)
                    ->first();
                    
                if ($existingAnswer) {
                    $results[] = [
                        'question_id' => $question->id,
                        'status' => 'already_answered',
                        'points' => 0
                    ];
                    continue;
                }
                
                $isCorrect = $answerOption->is_correct;
                $pointsEarned = $isCorrect ? $question->question_points : 0;
                
                // Créer la réponse
                UserAnswer::create([
                    'user_id' => $user->id,
                    'question_id' => $question->id,
                    'answer_option_id' => $answerOption->id,
                    'is_correct' => $isCorrect,
                    'points_earned' => $pointsEarned
                ]);
                
                $totalPoints += $pointsEarned;
                if ($isCorrect) $correctAnswers++;
                
                $results[] = [
                    'question_id' => $question->id,
                    'status' => 'submitted',
                    'is_correct' => $isCorrect,
                    'points' => $pointsEarned
                ];
            }
            
            // Mettre à jour les points de l'utilisateur
            $this->updateUserPoints($user, $totalPoints);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'results' => $results,
                    'summary' => [
                        'total_questions' => count($request->answers),
                        'correct_answers' => $correctAnswers,
                        'total_points_earned' => $totalPoints,
                        'success_rate' => count($request->answers) > 0 ? 
                            round(($correctAnswers / count($request->answers)) * 100, 2) : 0
                    ]
                ],
                'message' => 'Quiz soumis avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de l\'envoi de la réponse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user statistics
     */
    public function getUserStats()
    {
        try {
            $user = Auth::user();
            
            $totalAnswers = UserAnswer::where('user_id', $user->id)->count();
            $correctAnswers = UserAnswer::where('user_id', $user->id)->where('is_correct', true)->count();
            $totalPoints = UserAnswer::where('user_id', $user->id)->sum('points_earned');
            
            $statsByTheme = UserAnswer::where('user_answers.user_id', $user->id)
                ->join('questions', 'user_answers.question_id', '=', 'questions.id')
                ->join('themes', 'questions.theme_id', '=', 'themes.id')
                ->selectRaw('themes.id, themes.title, COUNT(user_answers.id) as answered_questions, 
                           SUM(CASE WHEN user_answers.is_correct = 1 THEN 1 ELSE 0 END) as correct_answers,
                           SUM(user_answers.points_earned) as total_points')
                ->groupBy('themes.id', 'themes.title')
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user,
                    'overall_stats' => [
                        'total_answers' => $totalAnswers,
                        'correct_answers' => $correctAnswers,
                        'incorrect_answers' => $totalAnswers - $correctAnswers,
                        'total_points' => $totalPoints,
                        'success_rate' => $totalAnswers > 0 ? round(($correctAnswers / $totalAnswers) * 100, 2) : 0
                    ],
                    'stats_by_theme' => $statsByTheme
                ],
                'message' => 'Statistiques utilisateur récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    private function updateUserPoints($user, $pointsToAdd)
    {
        $user->increment('points_accumulated', $pointsToAdd);
    }
}