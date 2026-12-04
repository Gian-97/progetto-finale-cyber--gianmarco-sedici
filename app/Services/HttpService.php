<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class HttpService
{
    protected $client;
    protected $allowedDomains = ['newsapi.org'];
    protected $allowedProtocols = ['http', 'https'];
    protected $refererHeader; // Intestazione Referer

    public function __construct()
    {
        $this->refererHeader = config('app.url');
        $this->client = new Client();
    }

    // OLD CODE
    // public function getRequest($url)
    // {
    //     $parsedUrl = parse_url($url);

    //     // Validate protocol
    //     if (!in_array($parsedUrl['scheme'], $this->allowedProtocols)) {
    //         return 'Protocol not allowed';
    //     }

    //     // Validate domain
    //     if (!isset($parsedUrl['host']) || !in_array($parsedUrl['host'], $this->allowedDomains)) {
    //         return 'Domain not allowed';
    //     }

    //     // Aggiungi l'intestazione Referer per le richieste al server locale
    //     $options['headers'] = ['Referer' => $this->refererHeader];

    //     try {
    //         $response = $this->client->request('GET', $url, $options);
    //         return $response->getBody()->getContents();
    //     } catch (RequestException $e) {
    //         return 'Something went wrong: ' . $e->getMessage();
    //     }
    // }


    // Nuovo codice con validazione dei protocolli e domini consentiti
    public function getRequest(string $url): array
    {
        $parsedUrl = parse_url($url);

        if (
            ! isset($parsedUrl['scheme'], $parsedUrl['host']) ||
            ! in_array($parsedUrl['scheme'], $this->allowedProtocols, true) ||
            ! in_array($parsedUrl['host'], $this->allowedDomains, true)
        ) {
            return ['error' => 'URL not allowed'];
        }

        try {
            $headers = [
                'Accept' => 'application/json',
            ];

            // Il servizio finanziario accetta richieste solo dal blog autorizzato.
            if ($parsedUrl['host'] === 'internal.finance') {
                $headers['Referer'] = $this->refererHeader;
            }

            $response = $this->client->request('GET', $url, [
                'http_errors' => false,
                'timeout' => 10,
                'headers' => $headers,
            ]);

            $data = json_decode(
                $response->getBody()->getContents(),
                true
            );

            if (! is_array($data)) {
                return ['error' => 'Invalid API response'];
            }

            if ($response->getStatusCode() >= 400) {
                return [
                    'error' => $data['message'] ?? 'NewsAPI request failed',
                ];
            }

            return $data;
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'News service unavailable'];
        }
    }

    // Nuovo metodo per ottenere le notizie in base al paese
    public function getNewsByCountry(string $country): array
    {
        $allowedCountries = ['it', 'gb', 'us'];

        if (! in_array($country, $allowedCountries, true)) {
            return ['error' => 'Country not allowed'];
        }

        $url = 'https://newsapi.org/v2/top-headlines?' . http_build_query([
            'country' => $country,
            'apiKey' => config('services.newsapi.api_key'),
        ]);

        return $this->getRequest($url);
    }
}
