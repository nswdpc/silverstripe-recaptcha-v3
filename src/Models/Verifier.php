<?php

namespace NSWDPC\SpamProtection;

use SilverStripe\Control\Controller;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use GuzzleHttp\Client;

/**
 * Verification model for reCAPTCHAv3
 * Communicates with the siteverify reCAPTCHA API endpoint
 * @author James
 */
class Verifier
{
    use Configurable;

    use Injectable;

    private static string $url_verify = "https://www.google.com/recaptcha/api/siteverify";

    private static string $secret_key = '';

    private static array $trusted_proxies = [];

    /**
     * Retrieve key from configuration
     */
    public function getSecretKey(): string
    {
        $secret_key = Environment::getEnv('NSWDPC_RECAPTCHA_SECRET_KEY');
        if (!$secret_key) {
            $secret_key = $this->config()->get('secret_key');
        }

        if (!$secret_key || !is_string($secret_key)) {
            return '';
        } else {
            return trim($secret_key);
        }
    }

    /**
     * Check a token returned from a RecaptchaV3
     * Each token is valid for 2 minutes
     * @param string $action used to verify the action
     * @throws \Exception
     */
    public function check(string $token, ?float $score = null, string $action = ""): ?TokenResponse
    {

        $secret_key = $this->getSecretKey();
        if ($secret_key === '') {
            throw new \Exception("Configuration failure");
        }

        // data for siteverify
        $data = [
            'secret' => $secret_key,
            'response' => $token
        ];

        // try to get a remote addy
        $remote_ip = $this->getRemoteAddr();
        if ($remote_ip !== '') {
            $data['remoteip'] = $remote_ip;
        }

        // POST and get a verification response
        $client = new Client();
        $response = $client->request(
            "POST",
            $this->config()->get('url_verify'),
            [ 'form_params' => $data ]
        );
        $statusCode = $response->getStatusCode();
        if ($statusCode !== 200) {
            throw new \Exception("Verification check returned {$statusCode}, expected 200");
        }

        $body = $response->getBody();
        $decoded = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            // return a TokenResponse model for the caller to decide on the action
            return new TokenResponse($decoded, $score, $action);
        }

        // failed in the decode or response collection
        return null;
    }

    /**
     * Get the remote client IP.
     */
    protected function getRemoteAddr(): string
    {
        $request = Controller::curr()->getRequest();
        $ip = $request->getIp();
        if (!is_string($ip)) {
            return '';
        } elseif (str_contains($ip, ',')) {
            // return the first IP found
            $ips = explode(',', $ip);
            $ip = $ips[0];
        }

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '';
        } else {
            return $ip;
        }
    }
}
