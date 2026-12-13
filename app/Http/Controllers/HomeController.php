<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Faq;
use App\Models\Package;
use App\Models\ProcessStep;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public const HOME_CACHE_KEY = 'bocahlabs_home_data';

    public function index(): View
    {
        $data = Cache::remember(self::HOME_CACHE_KEY, now()->addHour(), function (): array {
            return [
                'packages' => Package::active()->ordered()->get(),
                'addons' => Addon::active()->ordered()->get(),
                'processSteps' => ProcessStep::active()->ordered()->get(),
                'faqs' => Faq::active()->ordered()->get(),
                'settings' => Setting::allAsMap(),
            ];
        });

        return view('home', $data);
    }

    /**
     * Mengganti bahasa aktif dan menyimpannya di session serta cookie aman.
     */
    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = 'id';
        }

        $request->session()->put('locale', $locale);

        return redirect()
            ->route('home')
            ->withCookie(cookie(
                name: 'bocahlabs_lang',
                value: $locale,
                minutes: 60 * 24 * 365,
                path: '/',
                domain: null,
                secure: $request->isSecure(),
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            ));
    }

    /**
     * Menghasilkan sitemap XML dwibahasa.
     */
    public function sitemap(): Response
    {
        $baseUrl = htmlspecialchars(rtrim(url('/'), '/'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $lastmod = now()->toAtomString();

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
    <url>
        <loc>{$baseUrl}/</loc>
        <xhtml:link rel="alternate" hreflang="id" href="{$baseUrl}/?lang=id" />
        <xhtml:link rel="alternate" hreflang="en" href="{$baseUrl}/?lang=en" />
        <lastmod>{$lastmod}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
    </url>
</urlset>
XML;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}