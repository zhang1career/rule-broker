<?php

namespace App\Services;

use App\Models\EventMeta;
use App\Models\EventMetricRel;
use app\Utils\TypedValue;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Paganini\Exceptions\IllegalArgumentException;

class EvalService
{
    const API_METRIC_READ = '/api/metric/v1/m_snap/read';
    const API_RULE_EVAL = '/api/rule/eval';

    /**
     * @var Client
     */
    private Client $httpClient;

    /**
     * @var string
     */
    private string $metricReadUrl;

    /**
     * @var string
     */
    private string $ruleEvalUrl;


    public function __construct()
    {
        $this->httpClient = new Client();
        $_baseUrl = config('services.api_gateway.base_url');
        $this->metricReadUrl = $_baseUrl . self::API_METRIC_READ;
        $this->ruleEvalUrl = $_baseUrl . self::API_RULE_EVAL;
    }

    /**
     * @param int $traceId
     * @param string $auth
     * @param string $eventCode
     * @param int $userId
     * @param array $params
     * @return array
     * @throws IllegalArgumentException
     * @throws Exception
     */
    public function eval(int    $traceId,
                         string $auth,
                         string $eventCode,
                         int    $userId,
                         array  $params): array
    {
        // validate the existence of event_code
        $eventId = EventMeta::getEventIdByEventCode($eventCode);
        if (!$eventId) {
            throw new IllegalArgumentException("Event not found for event_code: $eventCode");
        }

        // query metricCodes by eventId
        $metricCodes = EventMetricRel::getMetricCodesByEventId($eventId);
        if (!$metricCodes) {
            throw new Exception("No metric codes found for event_id: $eventId");
        }

        // fetch metric values
        $metricValues = $this->fetchMetrics($traceId, $auth, $userId, $metricCodes);

        // prepare arguments
        $argsFromParams = $this->buildArgsFromParams($params);
        $argsFromMetrics = $this->buildArgsFromMetrics($metricCodes, $metricValues);
        $args = array_merge($argsFromMetrics, $argsFromParams);

        // query
        return $this->callRuleEval($traceId, $auth, $userId, $eventId, $args);
    }

    /**
     * @param int $traceId
     * @param string $auth
     * @param int $userId
     * @param array $metricCodes
     * @return array
     * @throws Exception
     */
    private function fetchMetrics(int    $traceId,
                                  string $auth,
                                  int    $userId,
                                  array  $metricCodes): array
    {
        $metrics = [];
        foreach ($metricCodes as $metricCode) {
            $metrics[] = [
                'code' => $metricCode,
                'v' => 1
            ];
        }

        $headers = [
            'X-Request-Id' => $traceId,
            'Authorization' => $auth,
            'Content-Type' => 'application/json',
        ];

        $requestBody = [
            'ec' => 'customer',
            'eid' => $userId,
            'metrics' => $metrics
        ];

        try {
            Log::debug('[eval] Calling metric API', [
                'url' => $this->metricReadUrl,
                'body' => $requestBody
            ]);

            $response = $this->httpClient
                ->post($this->metricReadUrl, [
                    'headers' => $headers,
                    'body' => $requestBody,
                    'timeout' => 30
                ]);
            if ($response->getStatusCode() !== 200) {
                throw new Exception("Metric API returned status code: " . $response->getStatusCode());
            }
            if ($response->getBody() === null || $response->getBody()->getContents() === null) {
                throw new Exception("Metric API returned empty content");
            }

            $responseBody = json_decode($response->getBody()->getContents(), true);
            if (!$responseBody || !isset($responseBody['code']) || $responseBody['code'] !== 0) {
                $errorMsg = $responseBody['errmsg'] ?? 'Unknown error';
                throw new Exception("Metric API error: $errorMsg");
            }
            if (!isset($responseBody['data']['values'])) {
                throw new Exception("Invalid response from metric API: missing data.values");
            }

            return $responseBody['data']['values'];
        } catch (GuzzleException $e) {
            Log::error('[eval] Metric API call failed', [
                'error' => $e->getMessage(),
                'url' => $url ?? null
            ]);
            throw new Exception("Failed to fetch metric values: " . $e->getMessage());
        }
    }

    /**
     * @param array $params
     * @return array
     */
    private function buildArgsFromParams(array $params): array
    {
        $arguments = [];

        foreach ($params as $key => $value) {
            $type = TypedValue::detectValueType($value);
            $arguments[$key] = [
                'value' => TypedValue::convertValue($value, $type),
                'type' => $type
            ];
        }

        return $arguments;
    }

    /**
     * @param array $metricCodes
     * @param array $metricValues
     * @return array
     */
    private function buildArgsFromMetrics(array $metricCodes, array $metricValues): array
    {
        $arguments = [];

        foreach ($metricCodes as $metricCode) {
            $value = $metricValues[$metricCode] ?? null;
            if ($value === null) {
                Log::warning('[eval] Metric value not found', [
                    'metric_code' => $metricCode
                ]);
                continue;
            }

            $type = TypedValue::detectValueType($value);
            $arguments[$metricCode] = [
                'value' => TypedValue::convertValue($value, $type),
                'type' => $type
            ];
        }

        return $arguments;
    }

    /**
     * @param int $traceId
     * @param string $auth
     * @param int $userId
     * @param int $eventId
     * @param array $arguments
     * @return array
     * @throws Exception
     */
    private function callRuleEval(int    $traceId,
                                  string $auth,
                                  int    $userId,
                                  int    $eventId,
                                  array  $arguments): array
    {
        $headers = [
            'X-Request-Id' => $traceId,
            'Authorization' => $auth,
            'Content-Type' => 'application/json',
        ];

        $requestBody = [
            'userId' => $userId,
            'eventId' => $eventId,
            'arguments' => $arguments
        ];

        try {
            Log::debug('[eval] Calling rule eval API', [
                'url' => $this->ruleEvalUrl,
                'body' => $requestBody
            ]);

            $response = $this->httpClient->post($this->ruleEvalUrl, [
                'headers' => $headers,
                'body' => $requestBody,
                'timeout' => 30
            ]);
            if ($response->getStatusCode() !== 200) {
                throw new Exception("Rule eval API returned status code: " . $response->getStatusCode());
            }
            if ($response->getBody() === null || $response->getBody()->getContents() === null) {
                throw new Exception("Rule eval API returned empty content");
            }
            $responseBody = json_decode($response->getBody()->getContents(), true);
            if (!$responseBody) {
                throw new Exception("Invalid response from rule eval API");
            }

            return $responseBody;
        } catch (GuzzleException $e) {
            Log::error('[eval] Rule eval API call failed', [
                'error' => $e->getMessage(),
                'url' => $url ?? null
            ]);
            throw new Exception("Failed to call rule eval API: " . $e->getMessage());
        }
    }
}

