<?php

namespace App\Support\OneSignal;

use GuzzleHttp\Client as HttpClient;
use Http\Discovery\Psr17Factory;
use OneSignal\Config;
use OneSignal\OneSignal;

class Client
{
    /**
     * One Signal client.
     *
     * @var OneSignal
     */
    protected OneSignal $oneSignal;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $config = new Config(
            $this->appId(),
            $this->apiKey()
        );
        $httpClient = new HttpClient();
        $requestFactory = $streamFactory = new Psr17Factory();
        $this->oneSignal = new OneSignal($config, $httpClient, $requestFactory, $streamFactory);
    }

    /**
     * OneSignal client.
     *
     * @return OneSignal
     */
    public function client(): OneSignal
    {
        return $this->oneSignal;
    }

    /**
     * Make.
     *
     * @return static
     */
    public static function make(): static
    {
        return new static();
    }

    /**
     * App ID.
     *
     * @return string|null
     */
    protected function appId(): ?string
    {
        return config('services.onesignal.app_id');
    }

    /**
     * API key.
     *
     * @return string|null
     */
    protected function apiKey(): ?string
    {
        return config('services.onesignal.rest_api_key');
    }
}
