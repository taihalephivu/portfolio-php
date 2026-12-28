<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/DataStore.php';

class PortfolioController extends BaseController
{
    public function index(): void
    {
        $profile  = DataStore::getProfile();
        $projects = DataStore::getPinnedProjects();
        $posts    = DataStore::getPosts();

        $isVI     = $this->lang === 'vi';
        $name     = trim(($isVI ? ($profile['name'] ?? '') : ($profile['name_en'] ?? '')) ?: ($profile['name'] ?? 'Hưng'));
        $jobTitle = trim(($profile['title'][$this->lang] ?? '') ?: ($profile['title']['vi'] ?? '') ?: 'Software Engineer');
        $bio      = trim(($profile['bio'][$this->lang] ?? '') ?: ($profile['bio']['vi'] ?? '') ?: ($profile['bio']['en'] ?? ''));

        $fullTitle = "{$name} – {$jobTitle} | hungtech";
        $desc = $this->trimMetaDescription(
            $bio !== ''
                ? $bio
                : ($isVI
                    ? "Portfolio cá nhân của {$name} ({$jobTitle}) – dự án nổi bật, bài viết kỹ thuật và thông tin liên hệ."
                    : "Personal portfolio of {$name} ({$jobTitle}) – featured projects, technical articles, and contact details.")
        );
        $canonical = $this->canonicalUrl('');
        $avatarUrl = $this->absoluteMediaUrl($profile['avatar'] ?? 'public/avatar.jpg');

        $sameAs = array_values(array_filter([
            $profile['social']['github']   ?? '',
            $profile['social']['linkedin'] ?? '',
            $profile['social']['facebook'] ?? '',
            $profile['social']['telegram'] ?? '',
        ]));

        $personSchema = [
            '@type'       => 'Person',
            '@id'         => $canonical . '#person',
            'name'        => $name,
            'url'         => $canonical,
            'image'       => $avatarUrl,
            'jobTitle'    => $jobTitle,
            'description' => $desc,
        ];
        if (!empty($profile['email'])) {
            $personSchema['email'] = 'mailto:' . $profile['email'];
        }
        if (!empty($sameAs)) {
            $personSchema['sameAs'] = $sameAs;
        }

        $seo = [
            'fullTitle'   => $fullTitle,
            'description' => $desc,
            'canonical'   => $canonical,
            'ogType'      => 'website',
            'ogImage'     => $avatarUrl,
            'twitterCard' => 'summary',
            'jsonLd'      => [
                '@context' => 'https://schema.org',
                '@graph'   => [
                    [
                        '@type'       => 'WebSite',
                        '@id'         => $canonical . '#website',
                        'url'         => $canonical,
                        'name'        => 'hungtech',
                        'description' => $desc,
                        'inLanguage'  => $isVI ? 'vi-VN' : 'en-US',
                        'publisher'   => ['@id' => $canonical . '#person'],
                    ],
                    $personSchema,
                ],
            ],
        ];

        $data = compact('profile', 'projects', 'posts', 'seo');
        $this->render('layout/header', $data);
        $this->render('pages/home',    $data);
        $this->render('layout/footer', $data);
    }

    public function projects(): void
    {
        $profile  = DataStore::getProfile();
        $projects = DataStore::getProjects();

        $isVI      = $this->lang === 'vi';
        $name      = trim(($isVI ? ($profile['name'] ?? '') : ($profile['name_en'] ?? '')) ?: 'Hưng');
        $pageTitle = $this->t['projects_all_title'] ?? ($isVI ? 'Tất Cả Dự Án' : 'All Projects');
        $desc      = $this->trimMetaDescription(
            $isVI
                ? "Tổng hợp tất cả các dự án web app, hệ thống và công cụ tiện ích do {$name} thiết kế và phát triển."
                : "A complete collection of web applications, systems, and developer tools built by {$name}."
        );
        $canonical = $this->canonicalUrl('projects');
        $avatarUrl = $this->absoluteMediaUrl($profile['avatar'] ?? 'public/avatar.jpg');

        $seo = [
            'description' => $desc,
            'canonical'   => $canonical,
            'ogType'      => 'website',
            'ogImage'     => $avatarUrl,
            'jsonLd'      => [
                '@context'    => 'https://schema.org',
                '@type'       => 'CollectionPage',
                'name'        => $pageTitle . ' | hungtech',
                'description' => $desc,
                'url'         => $canonical,
                'inLanguage'  => $isVI ? 'vi-VN' : 'en-US',
            ],
        ];

        $data = compact('profile', 'projects', 'pageTitle', 'seo');
        $this->render('layout/header', $data);
        $this->render('pages/projects', $data);
        $this->render('layout/footer', $data);
    }

    public function cv(): void
    {
        $profile   = DataStore::getProfile();
        $isVI      = $this->lang === 'vi';
        $name      = trim(($isVI ? ($profile['name'] ?? '') : ($profile['name_en'] ?? '')) ?: 'Hưng');
        $jobTitle  = trim($profile['title'][$this->lang] ?? $profile['title']['vi'] ?? 'Software Engineer');
        $pageTitle = 'Resume – ' . $name;
        $desc      = $this->trimMetaDescription(
            $isVI
                ? "CV trực tuyến, kinh nghiệm làm việc, học vấn và kỹ năng chuyên môn của {$name} ({$jobTitle})."
                : "Online CV, work experience, education, and technical skills of {$name} ({$jobTitle})."
        );
        $canonical = $this->canonicalUrl('cv');
        $avatarUrl = $this->absoluteMediaUrl($profile['avatar'] ?? 'public/avatar.jpg');

        $seo = [
            'description' => $desc,
            'canonical'   => $canonical,
            'ogType'      => 'profile',
            'ogImage'     => $avatarUrl,
            'jsonLd'      => [
                '@context'    => 'https://schema.org',
                '@type'       => 'ProfilePage',
                'name'        => $pageTitle . ' | hungtech',
                'description' => $desc,
                'url'         => $canonical,
                'inLanguage'  => $isVI ? 'vi-VN' : 'en-US',
                'mainEntity'  => [
                    '@type'    => 'Person',
                    'name'     => $name,
                    'jobTitle' => $jobTitle,
                    'image'    => $avatarUrl,
                    'url'      => $this->canonicalUrl(''),
                ],
            ],
        ];

        $data = compact('profile', 'pageTitle', 'seo');
        $this->render('layout/header', $data);
        $this->render('pages/cv',      $data);
        $this->render('layout/footer', $data);
    }

    public function notFound(): void
    {
        $pageTitle = '404 – ' . ($this->t['404_title'] ?? 'Page Not Found');
        $seo = [
            'description' => $this->t['404_desc'] ?? 'Page not found.',
            'canonical'   => '',
            'robots'      => 'noindex, follow',
        ];
        $this->render('layout/header', compact('pageTitle', 'seo'));
        $this->render('pages/404',     []);
        $this->render('layout/footer', []);
    }

    public function robotsTxt(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');

        $basePrefix = $this->base !== '' ? $this->base : '';
        $lines = [
            'User-agent: *',
            'Allow: /',
            "Disallow: {$basePrefix}/admin",
            "Disallow: {$basePrefix}/admin/",
            "Disallow: {$basePrefix}/api/",
            "Disallow: {$basePrefix}/data/",
            "Disallow: {$basePrefix}/cli/",
            "Disallow: {$basePrefix}/ebook/download/",
            '',
            'Sitemap: ' . $this->canonicalUrl('sitemap.xml'),
        ];
        echo implode("\n", $lines) . "\n";
        exit;
    }

    public function sitemapXml(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');

        $posts = DataStore::getPosts(true);
        $books = DataStore::getBooks(true);
        $latestPostDate = !empty($posts[0]['date'])
            ? date('Y-m-d', strtotime($posts[0]['date']))
            : date('Y-m-d');
        $latestBookDate = null;
        if (!empty($books[0])) {
            $rawBd = ($books[0]['finished_date'] ?? '') ?: ($books[0]['updated_at'] ?? '');
            if ($rawBd !== '') {
                $latestBookDate = date('Y-m-d', strtotime($rawBd));
            }
        }

        $urls = [
            ['loc' => $this->canonicalUrl(''),         'lastmod' => $latestPostDate, 'changefreq' => 'weekly',  'priority' => '1.0'],
            ['loc' => $this->canonicalUrl('projects'), 'lastmod' => null,            'changefreq' => 'weekly',  'priority' => '0.8'],
            ['loc' => $this->canonicalUrl('blog'),     'lastmod' => $latestPostDate, 'changefreq' => 'weekly',  'priority' => '0.8'],
            ['loc' => $this->canonicalUrl('ebook'),    'lastmod' => $latestBookDate, 'changefreq' => 'weekly',  'priority' => '0.8'],
            ['loc' => $this->canonicalUrl('cv'),       'lastmod' => null,            'changefreq' => 'monthly', 'priority' => '0.7'],
        ];

        foreach ($posts as $post) {
            if (empty($post['slug'])) continue;
            $postDate = !empty($post['date']) ? date('Y-m-d', strtotime($post['date'])) : null;
            $urls[] = [
                'loc'        => $this->canonicalUrl('blog/' . rawurlencode($post['slug'])),
                'lastmod'    => $postDate,
                'changefreq' => 'monthly',
                'priority'   => '0.7',
            ];
        }

        foreach ($books as $book) {
            if (empty($book['slug'])) continue;
            $rawBd = ($book['finished_date'] ?? '') ?: ($book['updated_at'] ?? '');
            $bookDate = $rawBd !== '' ? date('Y-m-d', strtotime($rawBd)) : null;
            $urls[] = [
                'loc'        => $this->canonicalUrl('ebook/' . rawurlencode($book['slug'])),
                'lastmod'    => $bookDate,
                'changefreq' => 'monthly',
                'priority'   => '0.7',
            ];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if (!empty($u['lastmod'])) {
                echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
            }
            echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            echo '    <priority>' . $u['priority'] . "</priority>\n";
            echo "  </url>\n";
        }
        echo "</urlset>\n";
        exit;
    }
}
