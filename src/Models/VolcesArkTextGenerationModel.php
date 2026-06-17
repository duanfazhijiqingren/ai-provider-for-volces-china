<?php

declare(strict_types=1);

namespace WordPress\VolcesArkAiProvider\Models;

use WordPress\AiClient\Common\Exception\InvalidArgumentException;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Messages\Enums\MessageRoleEnum;
use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiBasedModel;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Http\Util\ResponseUtil;
use WordPress\AiClient\Providers\Models\TextGeneration\Contracts\TextGenerationModelInterface;
use WordPress\AiClient\Results\DTO\Candidate;
use WordPress\AiClient\Results\DTO\GenerativeAiResult;
use WordPress\AiClient\Results\DTO\TokenUsage;
use WordPress\AiClient\Results\Enums\FinishReasonEnum;
use WordPress\AiClient\Tools\DTO\FunctionCall;
use WordPress\AiClient\Tools\DTO\FunctionDeclaration;
use WordPress\AiClient\Tools\DTO\WebSearch;
use WordPress\VolcesArkAiProvider\Provider\VolcesArkProvider;

/**
 * Class for a Volces Ark text generation model using the Chat Completions API.
 *
 * @since 1.0.0
 *
 * @phpstan-type UsageData array{
 *     prompt_tokens?: int,
 *     completion_tokens?: int,
 *     total_tokens?: int
 * }
 * @phpstan-type ChoiceData array{
 *     message?: array{role?: string, content?: string},
 *     finish_reason?: string,
 *     index?: int
 * }
 * @phpstan-type ResponseData array{
 *     id?: string,
 *     choices?: list<ChoiceData>,
 *     usage?: UsageData
 * }
 */
class VolcesArkTextGenerationModel extends AbstractApiBasedModel implements TextGenerationModelInterface
{
    /**
     * {@inheritDoc}
     *
     * @since 1.0.0
     */
    final public function generateTextResult(array $prompt): GenerativeAiResult
    {
        $httpTransporter = $this->getHttpTransporter();

        $params = $this->prepareGenerateTextParams($prompt);

        $request = new Request(
            HttpMethodEnum::POST(),
            VolcesArkProvider::url('chat/completions'),
            ['Content-Type' => 'application/json'],
            $params,
            $this->getRequestOptions()
        );

        $request = $this->getRequestAuthentication()->authenticateRequest($request);

        $response = $httpTransporter->send($request);
        ResponseUtil::throwIfNotSuccessful($response);
        return $this->parseResponseToGenerativeAiResult($response);
    }

    /**
     * Prepares the given prompt and the model configuration into parameters for the API request.
     *
     * @since 1.0.0
     *
     * @param list<Message> $prompt The prompt to generate text for.
     * @return array<string, mixed> The parameters for the API request.
     */
    protected function prepareGenerateTextParams(array $prompt): array
    {
        $config = $this->getConfig();

        $params = [
            'model' => $this->metadata()->getId(),
            'messages' => $this->prepareMessagesParam($prompt),
        ];

        $systemInstruction = $config->getSystemInstruction();
        if ($systemInstruction) {
            array_unshift($params['messages'], [
                'role' => 'system',
                'content' => $systemInstruction,
            ]);
        }

        $maxTokens = $config->getMaxTokens();
        if ($maxTokens !== null) {
            $params['max_tokens'] = $maxTokens;
        }

        $temperature = $config->getTemperature();
        if ($temperature !== null) {
            $params['temperature'] = $temperature;
        }

        $topP = $config->getTopP();
        if ($topP !== null) {
            $params['top_p'] = $topP;
        }

        $outputMimeType = $config->getOutputMimeType();
        $outputSchema = $config->getOutputSchema();
        if ($outputMimeType === 'application/json' && $outputSchema) {
            $params['response_format'] = [
                'type' => 'json_schema',
                'schema' => $outputSchema,
                'strict' => true,
            ];
        }

        $functionDeclarations = $config->getFunctionDeclarations();
        if (is_array($functionDeclarations) && !empty($functionDeclarations)) {
            $params['tools'] = $this->prepareToolsParam($functionDeclarations);
            $params['tool_choice'] = 'auto';
        }

        $customOptions = $config->getCustomOptions();
        foreach ($customOptions as $key => $value) {
            if (isset($params[$key])) {
                throw new InvalidArgumentException(
                    sprintf(
                        'The custom option "%s" conflicts with an existing parameter.',
                        $key
                    )
                );
            }
            $params[$key] = $value;
        }

        return $params;
    }

    /**
     * Prepares the messages parameter for the API request.
     *
     * @since 1.0.0
     *
     * @param list<Message> $messages The messages to prepare.
     * @return list<array<string, mixed>> The prepared messages parameter.
     */
    protected function prepareMessagesParam(array $messages): array
    {
        $prepared = [];
        foreach ($messages as $message) {
            $role = $message->getRole();
            $roleStr = $role === MessageRoleEnum::model() ? 'assistant' : 'user';

            $parts = $message->getParts();
            $content = [];

            foreach ($parts as $part) {
                $type = $part->getType();
                if ($type->isText()) {
                    $content[] = [
                        'type' => 'text',
                        'text' => $part->getText(),
                    ];
                } elseif ($type->isFile()) {
                    $file = $part->getFile();
                    if ($file) {
                        if ($file->isRemote() && $file->getUrl()) {
                            $content[] = [
                                'type' => 'image_url',
                                'image_url' => ['url' => $file->getUrl()],
                            ];
                        } elseif ($file->getDataUri()) {
                            $content[] = [
                                'type' => 'image_url',
                                'image_url' => ['url' => $file->getDataUri()],
                            ];
                        }
                    }
                } elseif ($type->isFunctionCall()) {
                    $functionCall = $part->getFunctionCall();
                    if ($functionCall) {
                        $prepared[] = [
                            'role' => 'assistant',
                            'tool_calls' => [[
                                'id' => $functionCall->getId(),
                                'type' => 'function',
                                'function' => [
                                    'name' => $functionCall->getName(),
                                    'arguments' => $functionCall->getArgs() ?? [],
                                ],
                            ]],
                        ];
                        continue 2;
                    }
                } elseif ($type->isFunctionResponse()) {
                    $functionResponse = $part->getFunctionResponse();
                    if ($functionResponse) {
                        $prepared[] = [
                            'role' => 'tool',
                            'tool_call_id' => $functionResponse->getId(),
                            'content' => json_encode($functionResponse->getResponse()),
                        ];
                        continue 2;
                    }
                }
            }

            $prepared[] = [
                'role' => $roleStr,
                'content' => count($content) === 1 ? $content[0]['text'] : $content,
            ];
        }

        return $prepared;
    }

    /**
     * Prepares the tools parameter for the API request.
     *
     * @since 1.0.0
     *
     * @param list<FunctionDeclaration> $functionDeclarations The function declarations.
     * @return list<array<string, mixed>> The prepared tools parameter.
     */
    protected function prepareToolsParam(array $functionDeclarations): array
    {
        $tools = [];
        foreach ($functionDeclarations as $functionDeclaration) {
            $tools[] = [
                'type' => 'function',
                'function' => [
                    'name' => $functionDeclaration->getName(),
                    'description' => $functionDeclaration->getDescription(),
                    'parameters' => $functionDeclaration->getParameters(),
                ],
            ];
        }
        return $tools;
    }

    /**
     * Parses the response from the API endpoint to a generative AI result.
     *
     * @since 1.0.0
     *
     * @param Response $response The response from the API endpoint.
     * @return GenerativeAiResult The parsed generative AI result.
     */
    protected function parseResponseToGenerativeAiResult(Response $response): GenerativeAiResult
    {
        /** @var ResponseData $responseData */
        $responseData = $response->getData();

        if (!isset($responseData['choices']) || !$responseData['choices']) {
            throw ResponseException::fromMissingData($this->providerMetadata()->getName(), 'choices');
        }
        if (!is_array($responseData['choices']) || !array_is_list($responseData['choices'])) {
            throw ResponseException::fromInvalidData(
                $this->providerMetadata()->getName(),
                'choices',
                'The value must be an indexed array.'
            );
        }

        $candidates = [];
        foreach ($responseData['choices'] as $index => $choice) {
            if (!is_array($choice)) {
                throw ResponseException::fromInvalidData(
                    $this->providerMetadata()->getName(),
                    "choices[{$index}]",
                    'The value must be an associative array.'
                );
            }
            $candidate = $this->parseChoiceToCandidate($choice, $index);
            if ($candidate !== null) {
                $candidates[] = $candidate;
            }
        }

        $id = isset($responseData['id']) && is_string($responseData['id']) ? $responseData['id'] : '';

        if (isset($responseData['usage']) && is_array($responseData['usage'])) {
            $usage = $responseData['usage'];
            $tokenUsage = new TokenUsage(
                $usage['prompt_tokens'] ?? 0,
                $usage['completion_tokens'] ?? 0,
                $usage['total_tokens'] ?? (($usage['prompt_tokens'] ?? 0) + ($usage['completion_tokens'] ?? 0))
            );
        } else {
            $tokenUsage = new TokenUsage(0, 0, 0);
        }

        $additionalData = $responseData;
        unset($additionalData['id'], $additionalData['choices'], $additionalData['usage']);

        return new GenerativeAiResult(
            $id,
            $candidates,
            $tokenUsage,
            $this->providerMetadata(),
            $this->metadata(),
            $additionalData
        );
    }

    /**
     * Parses a single choice from the API response into a Candidate object.
     *
     * @since 1.0.0
     *
     * @param ChoiceData $choice The choice data from the API response.
     * @param int $index The index of the choice.
     * @return Candidate|null The parsed candidate, or null if the choice should be skipped.
     */
    protected function parseChoiceToCandidate(array $choice, int $index): ?Candidate
    {
        if (!isset($choice['message']) || !is_array($choice['message'])) {
            return null;
        }

        $messageData = $choice['message'];
        $role = isset($messageData['role']) && $messageData['role'] === 'user'
            ? MessageRoleEnum::user()
            : MessageRoleEnum::model();

        $parts = [];

        if (isset($messageData['content'])) {
            $content = $messageData['content'];
            if (is_string($content)) {
                $parts[] = new MessagePart($content);
            } elseif (is_array($content)) {
                foreach ($content as $contentItem) {
                    if (is_array($contentItem) && isset($contentItem['type'])) {
                        if ($contentItem['type'] === 'text' && isset($contentItem['text'])) {
                            $parts[] = new MessagePart((string) $contentItem['text']);
                        }
                    }
                }
            }
        }

        if (isset($messageData['tool_calls']) && is_array($messageData['tool_calls'])) {
            foreach ($messageData['tool_calls'] as $toolCall) {
                if (
                    isset($toolCall['id'], $toolCall['function'], $toolCall['function']['name'])
                ) {
                    $args = null;
                    if (isset($toolCall['function']['arguments'])) {
                        $args = is_string($toolCall['function']['arguments'])
                            ? json_decode($toolCall['function']['arguments'], true)
                            : $toolCall['function']['arguments'];
                        if (!is_array($args) || empty($args)) {
                            $args = null;
                        }
                    }
                    $functionCall = new FunctionCall(
                        (string) $toolCall['id'],
                        (string) $toolCall['function']['name'],
                        $args
                    );
                    $parts[] = new MessagePart($functionCall);
                }
            }
        }

        if (empty($parts)) {
            return null;
        }

        $message = new Message($role, $parts);
        $finishReason = $this->parseFinishReason($choice['finish_reason'] ?? '');

        return new Candidate($message, $finishReason);
    }

    /**
     * Parses the finish reason from the API response.
     *
     * @since 1.0.0
     *
     * @param string $finishReason The finish reason string.
     * @return FinishReasonEnum The parsed finish reason.
     */
    protected function parseFinishReason(string $finishReason): FinishReasonEnum
    {
        switch ($finishReason) {
            case 'stop':
                return FinishReasonEnum::stop();
            case 'length':
                return FinishReasonEnum::length();
            case 'tool_calls':
                return FinishReasonEnum::toolCalls();
            case 'content_filter':
                return FinishReasonEnum::contentFilter();
            case 'error':
            case 'failed':
                return FinishReasonEnum::error();
            default:
                return FinishReasonEnum::stop();
        }
    }
}