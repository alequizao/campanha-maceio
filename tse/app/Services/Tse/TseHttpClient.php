<?php

namespace App\Services\Tse;

use App\Models\CollectionLog;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Wrapper sobre Guzzle com:
 *  - retry exponencial
 *  - registro em collection_logs
 *  - download em paralelo
 *  - User-Agent identificável (boas práticas com servidor público)
 */
class TseHttpClient
{
    private Client $http;
    private int    $retry;
    private int    $retryDelay;
    private int    $concurrency;

    public function __construct()
    {
        $this->retry       = (int) env('TSE_RETRY', 3);
        $this->retryDelay  = (int) env('TSE_RETRY_DELAY', 2);
        $this->concurrency = (int) env('TSE_CONCURRENCY', 8);

        $stack = HandlerStack::create();
        $stack->push(Middleware::retry(
            function ($retries, $request, $response = null, $exception = null) {
                if ($retries >= $this->retry) return false;
                if ($exception instanceof RequestException) return true;
                if ($response && $response->getStatusCode() >= 500) return true;
                if ($response && $response->getStatusCode() === 429) return true;
                return false;
            },
            fn($retries) => 1000 * $this->retryDelay * (2 ** $retries)
        ));

        $this->http = new Client([
            'handler'         => $stack,
            'timeout'         => (int) env('TSE_TIMEOUT', 15),
            'connect_timeout' => 5,
            'http_errors'     => false,
            'headers'         => [
                'User-Agent' => env('TSE_USER_AGENT', 'TseResultados/1.0'),
                'Accept'     => 'application/json,*/*;q=0.5',
            ],
            'verify' => true,
        ]);
    }

    /** Faz GET e devolve array decodificado, ou null em falha. */
    public function getJson(string $url, string $scope = 'misc'): ?array
    {
        $start = microtime(true);
        try {
            /** @var ResponseInterface $r */
            $r       = $this->http->get($url);
            $bytes   = $r->getBody()->getSize() ?? 0;
            $duration = (int) ((microtime(true) - $start) * 1000);
            $status   = $r->getStatusCode();
            $body     = (string) $r->getBody();
            $data     = $status === 200 ? json_decode($body, true) : null;

            $this->log($url, $scope, $status, $bytes, $duration, $data !== null);
            return $data;
        } catch (Throwable $e) {
            $duration = (int) ((microtime(true) - $start) * 1000);
            $this->log($url, $scope, null, 0, $duration, false, $e->getMessage());
            return null;
        }
    }

    /**
     * Baixa N URLs em paralelo. Retorna array [url => array|null].
     * @param string[] $urls
     */
    public function getMany(array $urls, string $scope = 'misc'): array
    {
        $results = [];
        $requests = function () use ($urls) {
            foreach ($urls as $url) {
                yield new Request('GET', $url);
            }
        };

        $pool = new Pool($this->http, $requests(), [
            'concurrency' => $this->concurrency,
            'fulfilled' => function (ResponseInterface $r, $idx) use (&$results, $urls, $scope) {
                $url   = $urls[$idx];
                $bytes = $r->getBody()->getSize() ?? 0;
                $body  = (string) $r->getBody();
                $data  = $r->getStatusCode() === 200 ? json_decode($body, true) : null;
                $results[$url] = $data;
                $this->log($url, $scope, $r->getStatusCode(), $bytes, 0, $data !== null);
            },
            'rejected' => function ($reason, $idx) use (&$results, $urls, $scope) {
                $url = $urls[$idx];
                $results[$url] = null;
                $msg = $reason instanceof Throwable ? $reason->getMessage() : (string) $reason;
                $this->log($url, $scope, null, 0, 0, false, $msg);
            },
        ]);

        $pool->promise()->wait();
        return $results;
    }

    private function log(string $url, string $scope, ?int $status, int $bytes, int $ms, bool $ok, ?string $err = null): void
    {
        try {
            CollectionLog::create([
                'endpoint'      => mb_substr($url, 0, 500),
                'scope'         => $scope,
                'status_code'   => $status,
                'payload_bytes' => $bytes,
                'duration_ms'   => $ms,
                'success'       => $ok,
                'error'         => $err,
                'processed_at'  => now(),
            ]);
        } catch (Throwable $e) { /* não pode quebrar o coletor */ }
    }
}
