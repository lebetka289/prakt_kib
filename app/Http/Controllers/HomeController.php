<?php

namespace App\Http\Controllers;

use App\Models\SchoolContent;
use App\Models\SchoolMedia;
use App\Models\SchoolModule;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $content = SchoolContent::query()->get()->keyBy('content_key');
        $modules = SchoolModule::query()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
        $photos = SchoolMedia::query()
            ->where('kind', 'photo')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return view('welcome', [
            'hero' => $content->get('hero'),
            'advantages' => $content->get('advantages'),
            'stats' => $content->get('stats'),
            'tariffs' => $content->get('tariffs'),
            'contacts' => $content->get('contacts'),
            'modules' => $modules,
            'photos' => $photos,
        ]);
    }
}
