<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** One question to OpenAI (Responses API), answered as JSON of a given shape. */
class OpenAi
{
    /**
     * @param array $properties JSON schema of each expected value
     * @param ?callable $beat called while the answer is being written
     */
    public function ask(string $instructions, string $input, array $properties, ?callable $beat = null): array
    {
        $key = config('services.openai.key') ?: throw new AssistantException('key', 'OPENAI_API_KEY is not set');

        try {
            $response = Http::withToken($key)->connectTimeout(15)->timeout(600)->withOptions(['stream' => true])
                ->post(rtrim(config('services.openai.url'), '/') . '/responses', [
                    'model' => config('services.openai.model'),
                    'instructions' => $instructions,
                    'input' => $input,
                    'max_output_tokens' => 64000,
                    'stream' => true,
                    'store' => false, // OpenAI does not keep the text for later use.
                    'text' => ['format' => [
                        'type' => 'json_schema',
                        'name' => 'answer',
                        'strict' => true,
                        'schema' => self::object($properties),
                    ]],
                ]);

            if ($response->failed()) {
                throw $this->problem($response->json('error') ?? [], $response->status());
            }

            $answer = $this->read($response, $beat);
        } catch (ConnectionException|\GuzzleHttp\Exception\TransferException $error) {
            throw new AssistantException('network', $error->getMessage());
        } catch (\RuntimeException $error) {
            // The connection broke while the answer was being read.
            throw $error instanceof AssistantException ? $error : new AssistantException('network', $error->getMessage());
        }

        $data = json_decode($answer, true);
        if (! is_array($data) || array_diff(array_keys($properties), array_keys($data))) {
            throw new AssistantException('failed', 'The answer does not have the expected shape');
        }

        return $data;
    }

    /** Every property required and no others, as strict answers demand. */
    public static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }

    /** Reads the event stream up to its last event, which holds the whole answer. */
    private function read(Response $response, ?callable $beat): string
    {
        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $buffer .= $body->read(8192);
            $beat && $beat();

            while (($end = strpos($buffer, "\n")) !== false) {
                $line = rtrim(substr($buffer, 0, $end));
                $buffer = substr($buffer, $end + 1);
                $event = str_starts_with($line, 'data:') ? json_decode(substr($line, 5), true) : null;

                switch ($event['type'] ?? null) {
                    case 'response.completed':
                        return $this->text($event['response']);
                    case 'response.incomplete':
                        $why = $event['response']['incomplete_details']['reason'] ?? '';
                        throw new AssistantException($why === 'content_filter' ? 'refused' : 'long', $why);
                    case 'response.failed':
                        throw $this->problem($event['response']['error'] ?? []);
                    case 'error':
                        throw $this->problem($event['error'] ?? $event);
                }
            }
        }

        throw new AssistantException('network', 'The answer ended early');
    }

    private function text(array $response): string
    {
        $parts = collect($response['output'])->where('type', 'message')->flatMap(fn ($message) => $message['content']);

        if ($refusal = $parts->firstWhere('type', 'refusal')) {
            throw new AssistantException('refused', $refusal['refusal'] ?? '');
        }

        return $parts->where('type', 'output_text')->pluck('text')->join('');
    }

    private function problem(array $error, int $status = 0): AssistantException
    {
        $code = ($error['code'] ?? '') . ' ' . ($error['type'] ?? '');

        return new AssistantException(match (true) {
            $status === 401 || $status === 403 => 'key',
            (bool) preg_match('/insufficient_quota|credit_balance|spend_limit|usage_limit/', $code) => 'credit',
            $status === 429 || $status === 503 || preg_match('/rate_limit|overloaded|slow_down/', $code) => 'busy',
            str_contains($code, 'context_length') => 'long',
            default => 'failed',
        }, trim("$status $code"));
    }
}
