<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/DataStore.php';
require_once __DIR__ . '/../core/Markdown.php';
require_once __DIR__ . '/../core/TelegramStorage.php';

class EbookController extends BaseController
{
    public const STATUS_LABELS = [
        'finished' => 'Đã đọc',
        'reading'  => 'Đang đọc',
        'want'     => 'Muốn đọc',
    ];

    public function index(): void
    {
        $books = DataStore::getBooks(true);
        $categories = [];
        foreach ($books as $b) {
            $cat = trim((string)($b['category'] ?? ''));
            if ($cat !== '' && !in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }

        $canonical = $this->canonicalUrl('ebook');
        $title     = 'Tủ Sách — hungtech';
        $desc      = 'Thư viện cá nhân của Đoàn Quang Hưng lưu trữ tóm tắt, trích dẫn và cảm nghĩ sau mỗi cuốn sách đã đọc.';
        $ogImage   = $this->absoluteMediaUrl('public/avatar.jpg');

        $seo = [
            'title'       => $title,
            'description' => $desc,
            'canonical'   => $canonical,
            'robots'      => 'index, follow',
            'ogType'      => 'website',
            'ogImage'     => $ogImage,
            'twitterCard' => 'summary',
            'jsonLd'      => [
                '@context' => 'https://schema.org',
                '@graph'   => [
                    [
                        '@type'       => 'CollectionPage',
                        'name'        => $title,
                        'description' => $desc,
                        'url'         => $canonical,
                        'inLanguage'  => 'vi-VN',
                    ],
                    [
                        '@type'           => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'hungtech', 'item' => $this->canonicalUrl('')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tủ sách',  'item' => $canonical],
                        ],
                    ],
                ],
            ],
        ];

        $isReader = false;
        $data = compact('books', 'categories', 'seo', 'isReader');
        $this->render('ebook/header', $data);
        $this->render('ebook/shelf',  $data);
        $this->render('ebook/footer', $data);
    }

    public function show(string $slug): void
    {
        $slug = rawurldecode($slug);
        $book = DataStore::getBookBySlug($slug);
        $canPreviewDraft = !empty($_GET['preview']) && Auth::isLoggedIn();

        if (!$book || (!($book['published'] ?? false) && !$canPreviewDraft)) {
            http_response_code(404);
            $seo = [
                'title'       => 'Không tìm thấy sách — Tủ Sách | hungtech',
                'description' => 'Cuốn sách bạn tìm không tồn tại hoặc chưa được xuất bản.',
                'canonical'   => '',
                'robots'      => 'noindex, follow',
                'ogType'      => 'website',
                'ogImage'     => $this->absoluteMediaUrl('public/avatar.jpg'),
                'twitterCard' => 'summary',
            ];
            $isReader = false;
            $this->render('ebook/header', compact('seo', 'isReader'));
            $this->render('ebook/404',    []);
            $this->render('ebook/footer', []);
            return;
        }

        $publishedBooks = DataStore::getBooks(true);
        $prevBook = null;
        $nextBook = null;
        foreach ($publishedBooks as $idx => $pb) {
            if (($pb['slug'] ?? '') === ($book['slug'] ?? '')) {
                $prevBook = $idx > 0 ? $publishedBooks[$idx - 1] : null;
                $nextBook = ($idx < count($publishedBooks) - 1) ? $publishedBooks[$idx + 1] : null;
                break;
            }
        }

        $rawContent      = (string)($book['content'] ?? '');
        $renderedContent = Markdown::toHtml($rawContent);
        $bookFile        = !empty($book['book_file_id']) ? DataStore::getTgFile((int)$book['book_file_id']) : null;

        $hasCover = !empty($book['cover_media_id']) || trim((string)($book['cover_url'] ?? '')) !== '';
        $coverRel = !empty($book['cover_media_id'])
            ? $this->url('ebook/media/cover/' . (int)$book['cover_media_id'])
            : trim((string)($book['cover_url'] ?? ''));
        $ogImage  = $hasCover
            ? (!empty($book['cover_media_id'])
                ? $this->canonicalUrl('ebook/media/cover/' . (int)$book['cover_media_id'])
                : $this->absoluteMediaUrl($coverRel))
            : $this->absoluteMediaUrl('public/avatar.jpg');

        $canonical = $this->canonicalUrl('ebook/' . rawurlencode($book['slug']));
        $title     = $book['title'] . ' — Tủ Sách | hungtech';
        $rawSum    = trim((string)($book['summary'] ?? ''));
        $desc      = $rawSum !== ''
            ? $this->trimMetaDescription($rawSum)
            : ($rawContent !== '' ? Markdown::plainExcerpt($rawContent, 160) : "Tóm tắt và cảm nghĩ về cuốn sách {$book['title']} của {$book['author']}.");

        $bookEntity = [
            '@type'  => 'Book',
            'name'   => $book['title'],
            'author' => ['@type' => 'Person', 'name' => $book['author'] ?? ''],
        ];
        if (!empty($book['category'])) {
            $bookEntity['genre'] = $book['category'];
        }
        if (!empty($book['pages']) && (int)$book['pages'] > 0) {
            $bookEntity['numberOfPages'] = (int)$book['pages'];
        }
        if ($hasCover) {
            $bookEntity['image'] = $ogImage;
        }

        $profile    = DataStore::getProfile();
        $ownerName  = trim(($profile['name'] ?? '') ?: 'Đoàn Quang Hưng');
        $reviewNode = [
            '@type'        => 'Review',
            'name'         => $title,
            'headline'     => $book['title'],
            'reviewBody'   => $desc,
            'url'          => $canonical,
            'inLanguage'   => 'vi-VN',
            'author'       => [
                '@type' => 'Person',
                'name'  => $ownerName,
                'url'   => $this->canonicalUrl(''),
            ],
            'itemReviewed' => $bookEntity,
        ];
        if (!empty($book['finished_date'])) {
            $reviewNode['datePublished'] = $book['finished_date'];
        }
        $rating = (int)($book['rating'] ?? 0);
        if ($rating > 0) {
            $reviewNode['reviewRating'] = [
                '@type'       => 'Rating',
                'ratingValue' => $rating,
                'bestRating'  => 5,
                'worstRating' => 1,
            ];
        }

        $seo = [
            'title'                => $title,
            'description'          => $desc,
            'canonical'            => ($book['published'] ?? false) ? $canonical : '',
            'robots'               => ($book['published'] ?? false) ? 'index, follow' : 'noindex, nofollow',
            'ogType'               => 'article',
            'ogImage'              => $ogImage,
            'twitterCard'          => $hasCover ? 'summary_large_image' : 'summary',
            'articlePublishedTime' => !empty($book['finished_date']) ? $book['finished_date'] : null,
            'articleAuthor'        => $ownerName,
            'jsonLd'               => [
                '@context' => 'https://schema.org',
                '@graph'   => [
                    $reviewNode,
                    [
                        '@type'           => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'hungtech',       'item' => $this->canonicalUrl('')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tủ sách',        'item' => $this->canonicalUrl('ebook')],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => $book['title'],   'item' => $canonical],
                        ],
                    ],
                ],
            ],
        ];

        $isReader   = true;
        $crumbTitle = $book['title'];
        $data = compact('book', 'bookFile', 'coverRel', 'renderedContent', 'prevBook', 'nextBook', 'seo', 'isReader', 'crumbTitle');
        $this->render('ebook/header', $data);
        $this->render('ebook/reader', $data);
        $this->render('ebook/footer', $data);
    }

    public function cover(int $mediaId): void
    {
        TelegramStorage::serveCover($mediaId);
    }

    public function download(string $slug): void
    {
        $slug = rawurldecode($slug);
        $book = DataStore::getBookBySlug($slug);
        $canPreviewDraft = !empty($_GET['preview']) && Auth::isLoggedIn();

        if (!$book || (!($book['published'] ?? false) && !$canPreviewDraft) || empty($book['book_file_id'])) {
            http_response_code(404);
            echo 'Không tìm thấy tệp sách.';
            exit;
        }

        TelegramStorage::streamBookFile((int)$book['book_file_id']);
    }

    public static function coverUrlForBook(array $book, string $base): string
    {
        if (!empty($book['cover_media_id'])) {
            return $base . '/ebook/media/cover/' . (int)$book['cover_media_id'];
        }
        return trim((string)($book['cover_url'] ?? ''));
    }

    public static function toneClass(string $tone): string
    {
        $clean = str_replace('tone-', '', trim($tone));
        $allowed = ['sage', 'slate', 'sand', 'clay', 'ink', 'plum'];
        return 'tone-' . (in_array($clean, $allowed, true) ? $clean : 'sand');
    }

    public static function renderStarsHtml(int $rating): string
    {
        if ($rating <= 0) {
            return '<span class="rating-empty">Chưa đánh giá</span>';
        }
        $html = '<span class="rating-stars" aria-label="' . $rating . ' trên 5 sao">';
        for ($i = 1; $i <= 5; $i++) {
            $cls = $i <= $rating ? 'star-on' : 'star-off';
            $html .= '<span class="' . $cls . '">★</span>';
        }
        $html .= '</span>';
        return $html;
    }

    public static function formatViDate(?string $iso): string
    {
        if (!$iso) return '—';
        $parts = explode('-', trim($iso));
        if (count($parts) !== 3) return htmlspecialchars($iso);
        return htmlspecialchars("{$parts[2]}/{$parts[1]}/{$parts[0]}");
    }
}
