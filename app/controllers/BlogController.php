<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/DataStore.php';
require_once __DIR__ . '/../core/Markdown.php';

class BlogController extends BaseController
{
    public function index(): void
    {
        $profile   = DataStore::getProfile();
        $posts     = DataStore::getPosts();
        $isVI      = $this->lang === 'vi';
        $name      = trim(($isVI ? ($profile['name'] ?? '') : ($profile['name_en'] ?? '')) ?: 'Hưng');
        $pageTitle = $this->t['nav_blog'] ?? 'Blog';
        $desc      = $this->trimMetaDescription(
            $isVI
                ? "Bài viết chia sẻ kiến thức lập trình, kiến trúc hệ thống, homelab và kinh nghiệm thực tế từ {$name}."
                : "Articles and technical notes on software engineering, systems, homelab, and practical lessons by {$name}."
        );
        $canonical = $this->canonicalUrl('blog');
        $avatarUrl = $this->absoluteMediaUrl($profile['avatar'] ?? 'public/avatar.jpg');

        $seo = [
            'description' => $desc,
            'canonical'   => $canonical,
            'ogType'      => 'website',
            'ogImage'     => $avatarUrl,
            'jsonLd'      => [
                '@context'    => 'https://schema.org',
                '@type'       => 'Blog',
                'name'        => $pageTitle . ' | hungtech',
                'description' => $desc,
                'url'         => $canonical,
                'inLanguage'  => $isVI ? 'vi-VN' : 'en-US',
            ],
        ];

        $data = compact('profile', 'posts', 'pageTitle', 'seo');
        $this->render('layout/header', $data);
        $this->render('pages/blog',    $data);
        $this->render('layout/footer', $data);
    }

    public function show(string $slug): void
    {
        $post = DataStore::getPostBySlug($slug);
        if (!$post || !($post['published'] ?? false)) {
            http_response_code(404);
            $pageTitle = '404 – ' . ($this->t['404_title'] ?? 'Page Not Found');
            $seo = [
                'description' => $this->t['404_desc'] ?? 'Page not found.',
                'canonical'   => '',
                'robots'      => 'noindex, follow',
            ];
            $this->render('layout/header', compact('pageTitle', 'seo'));
            $this->render('pages/404',     []);
            $this->render('layout/footer', []);
            return;
        }

        $profile    = DataStore::getProfile();
        $isVI       = $this->lang === 'vi';
        $pageTitle  = trim(($post['title'][$this->lang] ?? '') ?: ($post['title']['vi'] ?? ''));
        $rawSummary = trim(($post['summary'][$this->lang] ?? '') ?: ($post['summary']['vi'] ?? ''));
        $rawContent = (string)(($post['content'][$this->lang] ?? '') !== ''
            ? $post['content'][$this->lang]
            : ($post['content']['vi'] ?? ''));

        $parsed          = Markdown::toHtmlWithToc($rawContent);
        $renderedContent = $parsed['html'];
        $toc             = $parsed['toc'];
        $desc = $rawSummary !== ''
            ? $this->trimMetaDescription($rawSummary)
            : Markdown::plainExcerpt($rawContent, 160);
        if ($desc === '') {
            $desc = $pageTitle;
        }

        $canonical = $this->canonicalUrl('blog/' . rawurlencode($post['slug']));
        $hasImage  = !empty($post['image']);
        $ogImage   = $this->absoluteMediaUrl($hasImage ? $post['image'] : ($profile['avatar'] ?? 'public/avatar.jpg'));
        $isoDate   = !empty($post['date']) ? date('Y-m-d', strtotime($post['date'])) : date('Y-m-d');
        $author    = trim($post['author'] ?? (($isVI ? ($profile['name'] ?? '') : ($profile['name_en'] ?? '')) ?: 'Hưng'));
        $tags      = array_values(array_filter($post['tags'] ?? []));

        $blogSchema = [
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            'headline'         => $pageTitle,
            'description'      => $desc,
            'image'            => [$ogImage],
            'datePublished'    => $isoDate,
            'dateModified'     => $isoDate,
            'inLanguage'       => $isVI ? 'vi-VN' : 'en-US',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $canonical,
            ],
            'author'           => [
                '@type' => 'Person',
                'name'  => $author,
                'url'   => $this->canonicalUrl(''),
            ],
            'publisher'        => [
                '@type' => 'Person',
                'name'  => $author,
                'url'   => $this->canonicalUrl(''),
            ],
        ];
        if (!empty($tags)) {
            $blogSchema['keywords'] = implode(', ', $tags);
        }

        $seo = [
            'description'          => $desc,
            'canonical'            => $canonical,
            'ogType'               => 'article',
            'ogImage'              => $ogImage,
            'twitterCard'          => $hasImage ? 'summary_large_image' : 'summary',
            'articlePublishedTime' => $isoDate,
            'articleAuthor'        => $author,
            'articleTags'          => $tags,
            'jsonLd'               => $blogSchema,
        ];

        $data = compact('profile', 'post', 'renderedContent', 'toc', 'pageTitle', 'seo');
        $this->render('layout/header',   $data);
        $this->render('pages/blog-post', $data);
        $this->render('layout/footer',   $data);
    }
}
