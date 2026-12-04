<?php

namespace App\Livewire;

use GuzzleHttp\Client;
use Livewire\Component;
use App\Services\HttpService;

class LatestNews extends Component
{
    public $selectedApi;
    public $news;
    protected $httpService;

    public function __construct()
    {
        $this->httpService = app(HttpService::class);
    }

    // OLD CODE

    // public function fetchNews()
    // {
    //     if (filter_var($this->selectedApi, FILTER_VALIDATE_URL) === FALSE) {
    //         $this->news = 'Invalid URL';
    //         return;
    //     }

    //     $this->news = json_decode($this->httpService->getRequest($this->selectedApi), true);

    // }

    // Nuovo codice con validazione dei paesi consentiti
    public function fetchNews(): void
    {
        abort_unless(auth()->check() && auth()->user()->is_writer, 403);

        $this->news = $this->httpService
            ->getNewsByCountry((string) $this->selectedApi);
    }
    public function render()
    {
        return view('livewire.latest-news');
    }

    // Nuovo metodo per ottenere i dati finanziari
    public function getFinanceData(): array
    {
        abort_unless(auth()->check() && auth()->user()->is_admin, 403);

        return $this->httpService->getRequest(
            'http://internal.finance:8001/yser-data.php'
        );
    }
}
