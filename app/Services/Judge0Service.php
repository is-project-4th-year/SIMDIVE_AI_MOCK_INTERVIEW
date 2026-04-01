<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class Judge0Service
{
    private $client;
    private $baseUrl;

    public function __construct()
    {
        $this->baseUrl = env('JUDGE0_URL', 'http://localhost:2358');
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 120,
        ]);
    }

    /**
     * Execute code and wait for result
     */
    public function executeCode($sourceCode, $languageId, $stdin = '', $expectedOutput = null)
    {
        try {
            // Prepare payload with base64 encoding
            $payload = [
                'source_code' => base64_encode($sourceCode),
                'language_id' => (int)$languageId,
                'stdin' => base64_encode($stdin),
                'wait' => true
            ];

            if ($expectedOutput) {
                $payload['expected_output'] = base64_encode($expectedOutput);
            }

            $response = $this->client->post('/submissions', [
                'query' => [
                    'base64_encoded' => 'true',
                    'wait' => 'true'
                ],
                'json' => $payload
            ]);

            $result = json_decode($response->getBody(), true);
            
            // Decode the response fields
            if (isset($result['stdout']) && $result['stdout']) {
                $result['stdout'] = base64_decode($result['stdout']);
            }
            if (isset($result['stderr']) && $result['stderr']) {
                $result['stderr'] = base64_decode($result['stderr']);
            }
            if (isset($result['compile_output']) && $result['compile_output']) {
                $result['compile_output'] = base64_decode($result['compile_output']);
            }

            return $result;
        } catch (GuzzleException $e) {
            return [
                'error' => true,
                'message' => 'Judge0 connection failed: ' . $e->getMessage(),
                'status_code' => $e->getCode()
            ];
        }
    }

    /**
     * Submit code without waiting
     */
    public function submitCode($sourceCode, $languageId, $stdin = '')
    {
        try {
            $response = $this->client->post('/submissions', [
                'query' => ['base64_encoded' => 'false'],
                'json' => [
                    'source_code' => $sourceCode,
                    'language_id' => $languageId,
                    'stdin' => $stdin,
                ]
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            return [
                'error' => true,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get submission result by token
     */
    public function getSubmission($token)
    {
        try {
            $response = $this->client->get("/submissions/{$token}", [
                'query' => ['base64_encoded' => 'false']
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            return [
                'error' => true,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get available languages
     */
    public function getLanguages()
    {
        try {
            $response = $this->client->get('/languages');
            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            return [
                'error' => true,
                'message' => $e->getMessage()
            ];
        }
    }
}