<?php

namespace App\Http\Controllers;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LandingController extends Controller
{
    public function index()
    {
        return view('landing');
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /storage/\n\nSitemap: ".$this->siteUrl()."sitemap.xml\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $url = htmlspecialchars($this->siteUrl(), ENT_XML1);

        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.$url.'</loc></url></urlset>'."\n")
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function siteUrl(): string
    {
        return rtrim(config('app.url'), '/').'/';
    }

    public function qrcode()
    {
        $url = config('app.url');

        $qrcode = QrCode::format('svg')
            ->size(250)
            ->color(6, 52, 58)
            ->backgroundColor(255, 255, 255)
            ->margin(1)
            ->generate($url);

        return view('qrcode', compact('qrcode', 'url'));
    }
}
