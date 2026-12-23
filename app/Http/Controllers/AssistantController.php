<?php

namespace App\Http\Controllers;

use App\Support\ArticleAssistant;
use App\Support\AssistantException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssistantController extends Controller
{
    public function translate(Request $request)
    {
        $data = $request->validate($this->rules() + ['locale' => ['required', Rule::in(array_keys(ArticleAssistant::LANGUAGES))],
            'tags' => 'nullable|array|max:20', 'tags.*' => 'string|max:50']);

        return $this->answer(fn ($assistant, $beat) => $assistant->translate($data['title'], $data['content'], $data['locale'], $data['tags'] ?? [], $beat));
    }

    public function suggest(Request $request)
    {
        $data = $request->validate($this->rules());

        return $this->answer(fn ($assistant, $beat) => $assistant->suggest($data['title'], $data['content'], $beat));
    }

    /** The same help for every other form with Arabic texts. */
    public function translateFields(Request $request)
    {
        $data = $request->validate($this->fieldRules() + ['locale' => ['required', Rule::in(array_keys(ArticleAssistant::LANGUAGES))]]);

        return $this->answer(fn ($assistant, $beat) => $assistant->translateFields($data['fields'], $data['locale'], $beat));
    }

    public function correctFields(Request $request)
    {
        $data = $request->validate($this->fieldRules());

        return $this->answer(fn ($assistant, $beat) => $assistant->correctFields($data['fields'], $beat));
    }

    private function fieldRules(): array
    {
        return [
            'fields' => ['required', 'array', 'max:12', function ($name, $fields, $fail) {
                if (is_array($fields) && preg_grep('/^[a-z_]{1,40}$/', array_keys($fields), PREG_GREP_INVERT)) {
                    $fail(__('ai.errors.failed'));
                }
            }],
            'fields.*' => 'required|string|max:60000',
        ];
    }

    private function rules(): array
    {
        return ['title' => 'required|string|min:5|max:255', 'content' => 'required|string|min:20|max:400000'];
    }

    /**
     * A long article takes minutes. Spaces are sent meanwhile (JSON allows them before its start), so that
     * neither the browser nor the web server gives up waiting. Errors therefore travel in the body.
     */
    private function answer(callable $work)
    {
        return response()->stream(function () use ($work) {
            set_time_limit(600);
            $last = 0;
            $beat = function () use (&$last) {
                if (time() - $last >= 2) {
                    $last = time();
                    echo ' ';
                    ob_get_level() && ob_get_length() !== false && ! app()->runningUnitTests() && @ob_flush();
                    flush();
                }
            };

            try {
                $result = ['data' => $work(app(ArticleAssistant::class), $beat)];
            } catch (\Throwable $error) {
                $reason = $error instanceof AssistantException ? $error->getMessage() : 'failed';
                if (in_array($reason, ['failed', 'key', 'credit'])) {
                    report($error);
                }
                $result = ['error' => __("ai.errors.$reason")];
            }

            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        }, 200, ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store', 'X-Accel-Buffering' => 'no']);
    }
}
