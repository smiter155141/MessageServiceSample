<?php

namespace App\Providers;

use App\Enums\MiddlewareAlias;
use App\Support\Scramble\ProviderCredentialsType;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use LogicException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 設定訊息建立 API 的請求頻率限制。
        RateLimiter::for(MiddlewareAlias::Message->value, function (Request $request) {
            $system = $request->attributes->get('authenticated_system');

            if ($system === null) {
                throw new LogicException(
                    'Rate Limiter 必須在 Message Token 驗證後執行。'
                );
            }

            return [
                // 每個來源系統每秒最多 10 次。
                Limit::perSecond(10)->by($system->uuid),

                // 每個來源系統每分鐘最多 120 次。
                Limit::perMinute(120)->by($system->uuid),
            ];
        });

        Scramble::afterOpenApiGenerated(function (OpenApi $openApi): void {
            // 修正 Delivery Endpoint 的動態憑證 Schema。
            $schemaName = 'App\\Http\\Requests\\StoreDeliveryEndpointRequest';

            if ($openApi->components->hasSchema($schemaName)) {
                $schema = $openApi->components->getSchema($schemaName);

                if (
                    $schema->type instanceof ObjectType
                    && $schema->type->hasProperty('credentials')
                ) {
                    $schema->type->addProperty(
                        'credentials',
                        new ProviderCredentialsType
                    );
                }
            }

            // 定義管理 API 使用的 Bearer Token。
            $openApi->components->addSecurityScheme(
                'managementToken',
                SecurityScheme::http('bearer')
                    ->as('managementToken')
                    ->setDescription(
                        '管理 API 使用的 Management Token。'
                    )
            );

            // 定義訊息建立 API 使用的 Bearer Token。
            $openApi->components->addSecurityScheme(
                'messageToken',
                SecurityScheme::http('bearer')
                    ->as('messageToken')
                    ->setDescription(
                        'POST /messages/batch 使用的 Message Token。'
                            . ' 此 API 另外需要提供 system_uuid。'
                    )
            );

            // 建立共用的 Token 驗證錯誤 JSON Schema。
            $errorSchema = new ObjectType;

            $errorSchema->addProperty('success', new BooleanType);
            $errorSchema->addProperty('message', new StringType);
            $errorSchema->setRequired(['success', 'message']);

            // 建立各 API 共用的驗證錯誤回應。
            $unauthorizedResponse = Response::make(401)
                ->setDescription('API Token 缺少、無效、類型不符或已過期。')
                ->setContent('application/json', $errorSchema);

            $forbiddenResponse = Response::make(403)
                ->setDescription('來源系統未啟用，無權呼叫此 API。')
                ->setContent('application/json', $errorSchema);

            // 依照 API 路徑套用 Token 驗證方式及錯誤回應。
            foreach ($openApi->paths as $path) {
                foreach ($path->operations as $method => $operation) {
                    $isMessageBatchApi =
                        strtolower($method) === 'post'
                        && trim($path->path, '/') === 'messages/batch';

                    if ($isMessageBatchApi) {
                        $operation->addSecurity(
                            new SecurityRequirement([
                                'messageToken' => [],
                            ])
                        );
                    } else {
                        // 其他 API 使用 Management Token。
                        $operation->addSecurity(
                            new SecurityRequirement([
                                'managementToken' => [],
                            ])
                        );
                    }

                    // 避免覆蓋 Scramble 已經產生的相同狀態碼。
                    $existingCodes = array_map(
                        fn($response) => $response->code ?? null,
                        $operation->responses ?? []
                    );

                    if (! in_array(401, $existingCodes, true)) {
                        $operation->addResponse(
                            clone $unauthorizedResponse
                        );
                    }

                    if (! in_array(403, $existingCodes, true)) {
                        $operation->addResponse(
                            clone $forbiddenResponse
                        );
                    }
                }
            }
        });
    }
}
