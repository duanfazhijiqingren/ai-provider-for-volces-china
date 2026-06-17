<?php

declare(strict_types=1);

namespace WordPress\VolcesArkAiProvider\Metadata;

use WordPress\AiClient\Files\Enums\FileTypeEnum;
use WordPress\AiClient\Files\Enums\MediaOrientationEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleModelMetadataDirectory;
use WordPress\VolcesArkAiProvider\Provider\VolcesArkProvider;

/**
 * Class for the Volces Ark model metadata directory.
 *
 * @since 1.0.0
 *
 * @phpstan-type ModelsResponseData array{
 *     data: list<array{id: string, object?: string}>
 * }
 */
class VolcesArkModelMetadataDirectory extends AbstractOpenAiCompatibleModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     *
     * @since 1.0.0
     */
    protected function createRequest(HttpMethodEnum $method, string $path, array $headers = [], $data = null): Request
    {
        return new Request(
            $method,
            VolcesArkProvider::url($path),
            $headers,
            $data
        );
    }

    /**
     * {@inheritDoc}
     *
     * @since 1.0.0
     */
    protected function parseResponseToModelMetadataList(Response $response): array
    {
        /** @var ModelsResponseData $responseData */
        $responseData = $response->getData();
        if (!isset($responseData['data']) || !$responseData['data']) {
            throw ResponseException::fromMissingData('Volces Ark', 'data');
        }

        $allModalityCombinationsWithText = [
            [ModalityEnum::text()],
            [ModalityEnum::text(), ModalityEnum::image()],
        ];

        $gptCapabilities = [
            CapabilityEnum::textGeneration(),
            CapabilityEnum::chatHistory(),
        ];
        $gptBaseOptions = [
            new SupportedOption(OptionEnum::systemInstruction()),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::maxTokens()),
            new SupportedOption(OptionEnum::temperature()),
            new SupportedOption(OptionEnum::topP()),
            new SupportedOption(OptionEnum::stopSequences()),
            new SupportedOption(OptionEnum::presencePenalty()),
            new SupportedOption(OptionEnum::frequencyPenalty()),
            new SupportedOption(OptionEnum::outputMimeType(), ['text/plain', 'application/json']),
            new SupportedOption(OptionEnum::outputSchema()),
            new SupportedOption(OptionEnum::functionDeclarations()),
            new SupportedOption(OptionEnum::customOptions()),
        ];
        $gptOptions = array_merge($gptBaseOptions, [
            new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::text()]]),
        ]);
        $gptMultimodalOptions = array_merge($gptBaseOptions, [
            new SupportedOption(OptionEnum::inputModalities(), $allModalityCombinationsWithText),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::text()]]),
        ]);

        $imageCapabilities = [
            CapabilityEnum::imageGeneration(),
        ];
        $dalleImageOptions = [
            new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::image()]]),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::outputMimeType(), ['image/png']),
            new SupportedOption(OptionEnum::outputFileType(), [FileTypeEnum::inline(), FileTypeEnum::remote()]),
            new SupportedOption(OptionEnum::outputMediaOrientation(), [
                MediaOrientationEnum::square(),
                MediaOrientationEnum::landscape(),
                MediaOrientationEnum::portrait(),
            ]),
            new SupportedOption(OptionEnum::outputMediaAspectRatio(), ['1:1', '7:4', '4:7']),
            new SupportedOption(OptionEnum::customOptions()),
        ];
        $gptImageOptions = [
            new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::image()]]),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::outputMimeType(), ['image/png', 'image/jpeg', 'image/webp']),
            new SupportedOption(OptionEnum::outputFileType(), [FileTypeEnum::inline()]),
            new SupportedOption(OptionEnum::outputMediaOrientation(), [
                MediaOrientationEnum::square(),
                MediaOrientationEnum::landscape(),
                MediaOrientationEnum::portrait(),
            ]),
            new SupportedOption(OptionEnum::outputMediaAspectRatio(), ['1:1', '3:2', '2:3']),
            new SupportedOption(OptionEnum::customOptions()),
        ];

        $modelsData = (array) $responseData['data'];

        $models = array_values(
            array_map(
                static function (array $modelData) use (
                    $gptCapabilities,
                    $gptOptions,
                    $gptMultimodalOptions,
                    $imageCapabilities,
                    $dalleImageOptions,
                    $gptImageOptions
                ): ModelMetadata {
                    $modelId = $modelData['id'];

                    if (str_starts_with($modelId, 'dall-e-')) {
                        return new ModelMetadata(
                            $modelId,
                            $modelId,
                            $imageCapabilities,
                            $dalleImageOptions
                        );
                    }

                    if (str_starts_with($modelId, 'gpt-image-')) {
                        return new ModelMetadata(
                            $modelId,
                            $modelId,
                            $imageCapabilities,
                            $gptImageOptions
                        );
                    }

                    if (
                        str_starts_with($modelId, 'qwen-') ||
                        str_starts_with($modelId, 'llama-') ||
                        str_starts_with($modelId, 'mixtral-') ||
                        str_starts_with($modelId, 'falcon-') ||
                        str_starts_with($modelId, 'mistral-') ||
                        str_starts_with($modelId, 'internlm-')
                    ) {
                        if (self::supportsMultimodalInput($modelId)) {
                            return new ModelMetadata(
                                $modelId,
                                $modelId,
                                $gptCapabilities,
                                $gptMultimodalOptions
                            );
                        }
                        return new ModelMetadata(
                            $modelId,
                            $modelId,
                            $gptCapabilities,
                            $gptOptions
                        );
                    }

                    return new ModelMetadata($modelId, $modelId, [], []);
                },
                $modelsData
            )
        );

        usort($models, [$this, 'modelSortCallback']);

        return $models;
    }

    /**
     * Checks whether a model supports multimodal input.
     *
     * @since 1.0.0
     *
     * @param string $modelId The model ID.
     * @return bool True if the model supports multimodal input, false otherwise.
     */
    private static function supportsMultimodalInput(string $modelId): bool
    {
        return (bool) preg_match(
            '/^(qwen-vl|qwen-vl-plus|llama-3-.*-vision|internlm-xcomposer)/',
            $modelId
        );
    }

    /**
     * Callback function for sorting models by ID.
     *
     * @since 1.0.0
     *
     * @param ModelMetadata $a First model.
     * @param ModelMetadata $b Second model.
     * @return int Comparison result.
     */
    protected function modelSortCallback(ModelMetadata $a, ModelMetadata $b): int
    {
        $aId = $a->getId();
        $bId = $b->getId();

        if (str_contains($aId, '-preview') && !str_contains($bId, '-preview')) {
            return 1;
        }
        if (str_contains($bId, '-preview') && !str_contains($aId, '-preview')) {
            return -1;
        }

        $openSourcePrefixes = ['qwen-', 'llama-', 'mixtral-', 'falcon-', 'mistral-', 'internlm-'];
        
        $aHasPrefix = false;
        $bHasPrefix = false;
        foreach ($openSourcePrefixes as $prefix) {
            if (str_starts_with($aId, $prefix)) {
                $aHasPrefix = true;
            }
            if (str_starts_with($bId, $prefix)) {
                $bHasPrefix = true;
            }
        }

        if ($aHasPrefix && !$bHasPrefix) {
            return -1;
        }
        if ($bHasPrefix && !$aHasPrefix) {
            return 1;
        }

        return strcmp($a->getId(), $b->getId());
    }
}