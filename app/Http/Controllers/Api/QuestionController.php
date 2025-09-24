<?php
// app/Http/Controllers/Api/QuestionController.php
namespace App\Http\Controllers\Api;

use App\Models\Question;
use App\Models\Theme;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestionController extends Controller
{
    /**
     * Display a listing of the questions.
     */
    public function index(Request $request)
    {
        try {
            $query = Question::with(['theme', 'answerOptions']);

            if ($request->has('theme_id')) {
                $query->where('theme_id', $request->theme_id);
            }

            $questions = $query->orderBy('id')->get();

            return response()->json([
                'success' => true,
                'data' => $questions,
                'message' => 'Questions récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la récupération des questions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created question.
     */
    public function store(Request $request)
    {
        try {
            $question = Question::create([
                'theme_id' => $request->theme_id,
                'question_text' => $request->question_text,
                'question_point' => $request->question_point,
            ]);

            return response()->json([
                'success' => true,
                'data' => $question->load(['theme', 'answerOptions']),
                'message' => 'Question créée avec succès'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la création de la question : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified question.
     */
    public function show($id)
    {
        try {
            $question = Question::with(['theme.level', 'answerOptions'])->find($id);

            return response()->json([
                'success' => true,
                'data' => $question,
                'message' => 'Question récupérée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Question non trouvée'
            ], 404);
        }
    }

    /**
     * Update the specified question.
     */
    public function update(Request $request, $id)
    {
        try {
            $question = Question::find($id);
            $question->update([
                'theme_id' => $request->theme_id,
                'question_text' => $request->question_text,
                'question_point' => $request->question_point,
            ]);

            return response()->json([
                'success' => true,
                'data' => $question->load(['theme', 'answerOptions']),
                'message' => 'Question mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la mise à jour de la question : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified question.
     */
    public function destroy($id)
    {
        try {
            $question = Question::find($id);
            $question->delete();

            return response()->json([
                'success' => true,
                'message' => 'Question supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la suppression de la question : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get questions by theme ID
     */
    public function getByTheme($theme_id)
    {
        try {
            $theme = Theme::find($theme_id);
            $questions = Question::with(['answerOptions'])
                ->where('theme_id', $theme_id)
                ->orderBy('id')
                ->get();

            // Ajouter les réponses de l'utilisateur pour chaque question
            $user = Auth::user();
            $questions->each(function ($question) use ($user) {
                $userAnswer = $question->userAnswers()->where('user_id', $user->id)->first();
                $question->user_answer = $userAnswer;
                $question->is_answered = !is_null($userAnswer);
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'theme' => $theme,
                    'questions' => $questions
                ],
                'message' => 'Questions par thème récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer les questions par thème : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get random questions for a quiz
     */
    public function getQuizQuestions($theme_id, Request $request)
    {
        try {
            $limit = $request->get('limit', 10);
            $theme = Theme::find($theme_id);

            $questions = Question::with(['answerOptions'])
                ->where('theme_id', $theme_id)
                ->inRandomOrder()
                ->limit($limit)
                ->get();

            // Cacher les réponses correctes
            $questions->each(function ($question) {
                $question->answerOptions->each(function ($option) {
                    unset($option->is_correct);
                });
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'theme' => $theme,
                    'questions' => $questions,
                    'total_questions' => $questions->count()
                ],
                'message' => 'Questions du quiz récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la récupération des questions du quiz : ' . $e->getMessage()
            ], 500);
        }
    }
}
