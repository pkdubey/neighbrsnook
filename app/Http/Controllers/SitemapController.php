<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use App\Models\BlogPost;

class SitemapController extends Controller
{
    public function index()
    {
        $staticUrls = [
            'https://beta.neighbrsnook.com/',
            'https://neighbrsnook.com/blogs/',
            'https://neighbrsnook.com/privacy-policy/',
            'https://neighbrsnook.com/terms-conditions/',
            'https://neighbrsnook.com/delete-account/',
            'https://neighbrsnook.com/contact/',
        ];

        // Fetch dynamic blog URLs
        $blogs = BlogPost::select('slug', 'updated_at')->where('status', 1)->get();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        // Add static URLs
        foreach ($staticUrls as $url) {
            $xml .= '<url>';
            $xml .= '<loc>' . htmlspecialchars($url) . '</loc>';
            $xml .= '<changefreq>weekly</changefreq>';
            $xml .= '<priority>0.8</priority>';
            $xml .= '</url>';
        }

        // Add dynamic blogs
        foreach ($blogs as $blog) {
            $xml .= '<url>';
            $xml .= '<loc>' . htmlspecialchars('https://neighbrsnook.com/blogs/' . $blog->slug) . '</loc>';
            $xml .= '<lastmod>' . $blog->updated_at->format('Y-m-d') . '</lastmod>';
            $xml .= '<changefreq>weekly</changefreq>';
            $xml .= '<priority>0.7</priority>';
            $xml .= '</url>';
        }

        $xml .= '</urlset>';

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml'
        ]);
    }
}
