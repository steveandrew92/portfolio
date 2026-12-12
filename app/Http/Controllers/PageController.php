<?php

namespace App\Http\Controllers;

use App\Services\PortfolioDataService;
use App\Support\LegalPages;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly PortfolioDataService $portfolio,
    ) {}

    public function terms(): View
    {
        return $this->legal('terms');
    }

    public function privacy(): View
    {
        return $this->legal('privacy');
    }

    public function refund(): View
    {
        return $this->legal('refund');
    }

    private function legal(string $key): View
    {
        return view('pages.legal', [
            'data' => $this->portfolio->all(),
            'doc' => LegalPages::get($key),
            'updated' => LegalPages::UPDATED,
        ]);
    }
}
