<?php

declare(strict_types=1);

namespace WordPress\VolcesArkAiProvider\Provider;

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
use WordPress\AiClient\Providers\ApiBasedImplementation\ListModelsApiBasedProviderAvailability;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\VolcesArkAiProvider\Metadata\VolcesArkModelMetadataDirectory;
use WordPress\VolcesArkAiProvider\Models\VolcesArkImageGenerationModel;
use WordPress\VolcesArkAiProvider\Models\VolcesArkTextGenerationModel;

/**
 * 火山方舟 AI Provider 类
 *
 * @since 1.0.0
 */
class VolcesArkProvider extends AbstractApiProvider
{
    /**
     * 获取 API 基础 URL
     *
     * @since 1.0.0
     *
     * @return string 基础 URL
     */
    protected static function baseUrl(): string
    {
        return 'https://ark.cn-beijing.volces.com/api/v3';
    }

    /**
     * 创建模型实例
     *
     * @since 1.0.0
     *
     * @param ModelMetadata    $modelMetadata    模型元数据
     * @param ProviderMetadata $providerMetadata Provider 元数据
     * @return ModelInterface 模型实例
     * @throws RuntimeException 如果模型能力不支持
     */
    protected static function createModel(
        ModelMetadata $modelMetadata,
        ProviderMetadata $providerMetadata
    ): ModelInterface {
        $capabilities = $modelMetadata->getSupportedCapabilities();

        foreach ($capabilities as $capability) {
            if ($capability->isTextGeneration()) {
                return new VolcesArkTextGenerationModel($modelMetadata, $providerMetadata);
            }

            if ($capability->isImageGeneration()) {
                return new VolcesArkImageGenerationModel($modelMetadata, $providerMetadata);
            }

            if ($capability->isTextToSpeechConversion()) {
                throw new RuntimeException(
                    '火山方舟语音合成模型尚未实现。'
                );
            }
        }

        throw new RuntimeException(
            '不支持的模型能力: ' . implode(', ', $capabilities)
        );
    }

    /**
     * 创建 Provider 元数据
     *
     * @since 1.0.0
     *
     * @return ProviderMetadata Provider 元数据实例
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        $providerMetadataArgs = [
            'volces-ark',
            '火山方舟',
            ProviderTypeEnum::cloud(),
            'https://ark.volces.com/',
            RequestAuthenticationMethod::apiKey(),
        ];

        if (version_compare(AiClient::VERSION, '1.2.0', '>=')) {
            $description = function_exists('__')
                ? __('使用火山方舟进行文本和图像生成。', 'ai-provider-for-volces-china')
                : '使用火山方舟进行文本和图像生成。';
            $providerMetadataArgs[] = $description;
        }

        if (version_compare(AiClient::VERSION, '1.3.0', '>=')) {
            $providerMetadataArgs[] = dirname(__DIR__, 2) . '/assets/images/volces.svg';
        }

        return new ProviderMetadata(...$providerMetadataArgs);
    }

    /**
     * 创建 Provider 可用性检查器
     *
     * @since 1.0.0
     *
     * @return ProviderAvailabilityInterface 可用性检查器实例
     */
    protected static function createProviderAvailability(): ProviderAvailabilityInterface
    {
        return new ListModelsApiBasedProviderAvailability(
            static::modelMetadataDirectory()
        );
    }

    /**
     * 创建模型元数据目录
     *
     * @since 1.0.0
     *
     * @return ModelMetadataDirectoryInterface 模型元数据目录实例
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new VolcesArkModelMetadataDirectory();
    }
}