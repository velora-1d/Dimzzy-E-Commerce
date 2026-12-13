<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YoGatewayService
{
    private $apiKey;

    private $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.yogateway.api_key');
        $this->baseUrl = config('services.yogateway.base_url', 'https://yogateway.web.id/api.php');
    }

    /**
     * Create payment transaction
     *
     * @param  float  $amount
     * @return array|null
     */
    public function createPayment($amount)
    {
        if (empty($this->apiKey) || empty($this->baseUrl)) {
            Log::error('YoGateway createPayment aborted: missing API configuration');

            return null;
        }

        try {
            $response = Http::timeout(15)->get($this->baseUrl, [
                'action' => 'createpayment',
                'apikey' => $this->apiKey,
                'amount' => $amount,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['status']) && $data['status'] === true) {
                    return $data['result'];
                }
            }

            Log::error('YoGateway createPayment failed', [
                'response' => $response->body(),
                'amount' => $amount,
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('YoGateway createPayment exception', [
                'message' => $e->getMessage(),
                'amount' => $amount,
            ]);

            return null;
        }
    }

    /**
     * Check payment status
     *
     * @param  string  $trxid
     * @return array|null
     */
    public function checkStatus($trxid)
    {
        if (empty($this->apiKey) || empty($this->baseUrl) || empty($trxid)) {
            Log::error('YoGateway checkStatus aborted: missing configuration or trxid');

            return null;
        }

        try {
            $response = Http::timeout(15)->get($this->baseUrl, [
                'action' => 'checkstatus',
                'apikey' => $this->apiKey,
                'trxid' => $trxid,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['status']) && $data['status'] === true) {
                    return $data['result'];
                }
            }

            Log::error('YoGateway checkStatus failed', [
                'response' => $response->body(),
                'trxid' => $trxid,
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('YoGateway checkStatus exception', [
                'message' => $e->getMessage(),
                'trxid' => $trxid,
            ]);

            return null;
        }
    }
}
