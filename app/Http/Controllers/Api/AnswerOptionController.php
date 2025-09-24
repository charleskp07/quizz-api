<?php
// app/Http/Controllers/Api/AnswerOptionController.php
namespace App\Http\Controllers\Api;

use App\Models\AnswerOption;
use App\Models\Question;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AnswerOptionController extends Controller
{
    /**
     * Display a listing of the answer options.
     */
    public function index(Request $request)
    {
        try {
            $query = AnswerOption::with(['question']);

            if ($request->has('question_id')) {
                $query->where('question_id', $request->question_id);
            }

            $answerOptions = $query->orderBy('order')->get();

            return response()->json([
                'success' => true,
                'data' => $answerOptions,
                'message' => 'Options de réponse récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer les options de réponse : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created answer option.
     */
    public function store(Request $request)
    {
        try {
            $answerOption = AnswerOption::create([
                'question_id'=>$request->question_id,
                'option_text'=>$request->option_text,
                'is_correct'=>$request->is_correct,
                'order'=>$request->order,
            ]);

            return response()->json([
                'success' => true,
                'data' => $answerOption->load('question'),
                'message' => 'Option de réponse créée avec succès'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la création de l\'option de réponse : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified answer option.
     */
    public function show($id)
    {
        try {
            $answerOption = AnswerOption::with(['question.theme'])->find($id);

            return response()->json([
                'success' => true,
                'data' => $answerOption,
                'message' => 'Option de réponse récupérée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Option de réponse non trouvée'
            ], 404);
        }
    }

    /**
     * Update the specified answer option.
     */
    public function update(Request $request, $id)
    {
        try {
            $answerOption = AnswerOption::find($id);
            $answerOption->update([
                'question_id'=>$request->question_id,
                'option_text'=>$request->option_text,
                'is_correct'=>$request->is_correct,
                'order'=>$request->order,
            ]);

            return response()->json([
                'success' => true,
                'data' => $answerOption->load('question'),
                'message' => 'Option de réponse mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la mise à jour de l\'option de réponse : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified answer option.
     */
    public function destroy($id)
    {
        try {
            $answerOption = AnswerOption::find($id);
            $answerOption->delete();

            return response()->json([
                'success' => true,
                'message' => 'Option de réponse supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Échec de la suppression de l\'option de réponse : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get answer options by question ID
     */
    public function getByQuestion($question_id)
    {
        try {
            $question = Question::find($question_id);
            $answerOptions = AnswerOption::where('question_id', $question_id)
                ->orderBy('order')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'question' => $question,
                    'answer_options' => $answerOptions
                ],
                'message' => 'Options de réponse par question récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer les options de réponse par question : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reorder answer options
     */
    public function reorder(Request $request, $question_id)// Cette focntion permet de reordonner les options de reponse pour eviter la memoirisation
    {
        try {
            $request->validate([
                'order' => 'required|array',
                'order.*' => 'required|integer|exists:answer_options,id'
            ]);

            foreach ($request->order as $index => $option_id) {
                AnswerOption::where('id', $option_id)
                    ->where('question_id', $question_id)
                    ->update(['order' => $index + 1]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Answer options reordered successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reorder answer options: ' . $e->getMessage()
            ], 500);
        }
    }
}
