<?php

namespace App\Http\Controllers;

use App\Components\ApiResponse;
use App\Services\EvalService;
use App\Utils\ParamUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Paganini\Exceptions\IllegalArgumentException;
use Paganini\Utils\ApiGatewayUtil;
use Paganini\Utils\AuthorizationUtil;


class RuleBrokerController extends Controller
{

    /**
     * Eval Service
     *
     * @var EvalService
     */
    private EvalService $evalService;

    /**
     * User name for API Gateway
     *
     * @var string
     */
    private string $user;


    public function __construct(EvalService $evalService)
    {
        $this->evalService = $evalService;
        $this->user = config('services.api_gateway.account.rule-broker.username');
    }

    /**
     * 执行评估
     *
     * @param Request $request
     * @return array
     * @throws IllegalArgumentException
     */
    public function eval(Request $request): array
    {
        Log::info('[eval] request received, param=', $request->all());

        // validate arguments
        $traceId = $request->header('X-Request-Id');
        if ($traceId === null) {
            throw new IllegalArgumentException('X-Request-Id can not be null');
        }
        $traceId = ParamUtil::getIntValue($traceId);


        $accessToken = ApiGatewayUtil::getAccessToken(Redis::connection(), $this->user);
        if (!$accessToken) {
            throw new IllegalArgumentException('Missing access token for rule-broker account');
        }
        $bearerToken = AuthorizationUtil::buildBearerToken($accessToken);

        $eventCode = $request->header('X-Event-Code');
        if (!$eventCode) {
            throw new IllegalArgumentException('Event code can not be null');
        }

        $userId = $request->input('userId');
        if (!$userId) {
            throw new IllegalArgumentException('Missing userId in request body');
        }
        $userId = ParamUtil::getIntValue($userId);

        Log::info('[eval] param:', [
            'event_code' => $eventCode,
            'userId' => $userId
        ]);

        // query
        $result = $this->evalService->eval($traceId, $bearerToken, $eventCode, $userId, request()->all());

        return ApiResponse::ok($result);
    }

}

