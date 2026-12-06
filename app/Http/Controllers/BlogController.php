<?php

namespace App\Http\Controllers;

use File;
use Illuminate\Http\Request;
use Spatie\LaravelMarkdown\MarkdownRenderer;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $htmlPath = resource_path('posts/index.html');
        $bladePath = resource_path('posts/index.blade.php');
        if (File::exists($bladePath)) {
            $content = view()->file($bladePath)->render();

            return view('blog.post', compact('content'));
        }

        if (File::exists($htmlPath)) {
            $content = File::get($htmlPath);

            return view('blog.post', compact('content'));
        }

        abort(404);
    }

    public function post(Request $request, $post_name)
    {
        // Allow only safe filenames (letters, numbers, dashes)
        if (! preg_match('/^[a-z0-9\-]+$/i', $post_name)) {
            abort(404);
        }

        $htmlPath = resource_path("posts/{$post_name}.html");
        $bladePath = resource_path("posts/{$post_name}.blade.php");
        $mdPath = resource_path("posts/{$post_name}.md.blade.php");

        if (File::exists($bladePath)) {
            $content = view()->file($bladePath)->render();
        } elseif (File::exists($htmlPath)) {
            $content = File::get($htmlPath);
        } elseif (File::exists($mdPath)) {
            $renderer = new MarkdownRenderer([], true, 'github-dark-high-contrast');
            $rawContent = view()->file($mdPath)->render();
            $renderedContent = $renderer->toHtml($rawContent);
            $content = (string) $renderedContent;
        } else {
            abort(404);
        }

        return view('blog.post', compact('content'));
    }
}
