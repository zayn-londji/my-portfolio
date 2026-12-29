<?php

namespace App\Http\Controllers;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\Post;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $featuredCase = CaseStudy::published()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->first()
            ?? CaseStudy::published()->where('show_on_home', true)->orderBy('sort_order')->first();

        $heroCase = CaseStudy::published()
            ->where('is_hero_featured', true)
            ->orderBy('sort_order')
            ->first()
            ?? $featuredCase;

        $homeCaseStudies = CaseStudy::published()
            ->where('show_on_home', true)
            ->when($featuredCase, fn ($q) => $q->whereKeyNot($featuredCase->getKey()))
            ->orderBy('sort_order')
            ->get();

        $latestPosts = Post::published()->latest('published_at')->take(3)->get();
        $featuredCourses = Course::published()->where('is_featured', true)->take(3)->get();
        if ($featuredCourses->isEmpty()) {
            $featuredCourses = Course::published()->latest('id')->take(3)->get();
        }

        return view('pages.home', compact('heroCase', 'featuredCase', 'homeCaseStudies', 'latestPosts', 'featuredCourses'));
    }

    public function caseStudies(Request $request): View
    {
        $category = $request->string('categorie')->toString();

        $categories = CaseStudy::published()
            ->select('category')
            ->distinct()
            ->pluck('category');

        $caseStudies = CaseStudy::published()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('sort_order')
            ->get();

        return view('pages.case-studies.index', compact('caseStudies', 'categories', 'category'));
    }

    public function showCaseStudy(CaseStudy $caseStudy): View
    {
        $others = CaseStudy::published()
            ->where('id', '!=', $caseStudy->id)
            ->orderBy('sort_order')
            ->take(2)
            ->get();

        return view('pages.case-studies.show', compact('caseStudy', 'others'));
    }

    public function services(): View
    {
        return view('pages.services');
    }

    public function courses(): View
    {
        $courses = Course::published()->latest('id')->get();

        return view('pages.courses.index', compact('courses'));
    }

    public function showCourse(Course $course): View
    {
        abort_unless($course->is_published, 404);

        $hasAccess = auth()->check() && auth()->user()->hasAccessTo('course', $course->id);

        return view('pages.courses.show', compact('course', 'hasAccess'));
    }

    public function blog(): View
    {
        return view('pages.blog.index');
    }

    public function showPost(Post $post): View
    {
        abort_unless(
            $post->status === 'published'
            && $post->published_at !== null
            && $post->published_at->lte(now()),
            404
        );

        $hasAccess = ! $post->is_premium
            || (auth()->check() && auth()->user()->hasAccessTo('post', $post->id));

        $relatedPosts = Post::published()
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->take(2)
            ->get();

        return view('pages.blog.show', compact('post', 'hasAccess', 'relatedPosts'));
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function legalPage(string $page): View
    {
        abort_unless(in_array($page, ['confidentialite', 'cookies', 'mentions-legales'], true), 404);

        $contentKey = match ($page) {
            'confidentialite' => 'legal_privacy_content',
            'cookies' => 'legal_cookies_content',
            default => 'legal_notice_content',
        };
        $title = match ($page) {
            'confidentialite' => 'Politique de confidentialité',
            'cookies' => 'Politique de cookies',
            default => 'Mentions légales',
        };

        $content = (string) SiteSetting::get($contentKey, '');
        if ($page === 'mentions-legales') {
            $content = str_replace(
                ['[[publisher]]', '[[status]]', '[[address]]', '[[host]]'],
                [SiteSetting::get('legal_publisher_name'), SiteSetting::get('legal_publisher_status'), SiteSetting::get('legal_address'), SiteSetting::get('legal_host')],
                $content,
            );
        }

        return view('pages.legal', [
            'title' => $title,
            'content' => $content,
            'page' => $page,
        ]);
    }
}
