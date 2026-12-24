<?php
$bTone  = EbookController::toneClass($book['cover_tone'] ?? 'sand');
$bSt    = $book['status'] ?? 'finished';
$bStLbl = EbookController::STATUS_LABELS[$bSt] ?? $bSt;
$bRate  = (int)($book['rating'] ?? 0);
$bCat   = trim((string)($book['category'] ?? ''));
$bPages = (int)($book['pages'] ?? 0);
$fDate  = trim((string)($book['finished_date'] ?? ''));
$isDraftPreview = !($book['published'] ?? false);

$downloadExt = '';
if (!empty($bookFile['filename'])) {
    $ext = strtoupper(pathinfo($bookFile['filename'], PATHINFO_EXTENSION));
    $downloadExt = $ext !== '' ? $ext : 'FILE';
}
$downloadUrl = $base . '/ebook/download/' . rawurlencode($book['slug']) . ($isDraftPreview ? '?preview=1' : '');
?>
    <main class="view-reader" id="view-reader">
        <article class="reader-article" id="reader-article">
            <a href="<?php echo $base; ?>/ebook" class="reader-back">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Quay lại tủ sách</span>
            </a>

            <?php if ($isDraftPreview): ?>
            <div class="draft-banner">Bản nháp xem trước (chưa công khai trên tủ sách)</div>
            <?php endif; ?>

            <header class="reader-header">
                <?php if (!empty($coverRel)): ?>
                <div class="book-cover reader-cover has-image">
                    <img src="<?php echo htmlspecialchars($coverRel); ?>"
                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                         fetchpriority="high"
                         decoding="async">
                </div>
                <?php else: ?>
                <div class="book-cover <?php echo htmlspecialchars($bTone); ?> reader-cover">
                    <div class="book-cover-top">
                        <span><?php echo htmlspecialchars($bCat ?: 'Sách'); ?></span>
                    </div>
                    <div class="book-cover-title"><?php echo htmlspecialchars($book['title']); ?></div>
                    <div class="book-cover-author"><?php echo htmlspecialchars($book['author'] ?? ''); ?></div>
                </div>
                <?php endif; ?>

                <div>
                    <h1 class="reader-title"><?php echo htmlspecialchars($book['title']); ?></h1>
                    <?php if (!empty($book['summary'])): ?>
                    <p class="reader-subtitle"><?php echo htmlspecialchars($book['summary']); ?></p>
                    <?php endif; ?>
                </div>
            </header>

            <div class="props-table">
                <div class="prop-key">Tác giả</div>
                <div class="prop-val"><?php echo htmlspecialchars($book['author'] ?: '—'); ?></div>
                <div class="prop-key">Thể loại</div>
                <div class="prop-val"><span class="tbl-cat"><?php echo htmlspecialchars($bCat ?: '—'); ?></span></div>
                <div class="prop-key">Trạng thái</div>
                <div class="prop-val"><span class="status-pill <?php echo htmlspecialchars($bSt); ?>"><?php echo htmlspecialchars($bStLbl); ?></span></div>
                <div class="prop-key">Đánh giá</div>
                <div class="prop-val"><?php echo EbookController::renderStarsHtml($bRate); ?></div>
                <div class="prop-key">Ngày đọc xong</div>
                <div class="prop-val">
                    <?php if ($fDate !== ''): ?>
                        <time datetime="<?php echo htmlspecialchars($fDate); ?>"><?php echo EbookController::formatViDate($fDate); ?></time>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </div>
                <div class="prop-key">Số trang</div>
                <div class="prop-val"><?php echo $bPages > 0 ? $bPages . ' trang' : '—'; ?></div>
            </div>

            <?php if (!empty($bookFile)): ?>
            <div class="reader-download-box">
                <div class="reader-download-info">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <div class="reader-download-meta">
                        <span class="reader-download-name"><?php echo htmlspecialchars($bookFile['filename']); ?></span>
                        <span class="reader-download-sub"><?php echo htmlspecialchars($downloadExt); ?> · <?php echo htmlspecialchars(DataStore::formatBytes((int)$bookFile['size'])); ?></span>
                    </div>
                </div>
                <a href="<?php echo htmlspecialchars($downloadUrl); ?>" class="reader-download-btn" rel="nofollow">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Tải sách</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if (!empty($book['quote'])): ?>
            <blockquote class="reader-quote">“<?php echo htmlspecialchars($book['quote']); ?>”</blockquote>
            <?php endif; ?>

            <div class="reader-body">
                <?php if (!empty($book['highlights']) && is_array($book['highlights'])): ?>
                <div class="highlights-box">
                    <div class="highlights-title">Ý chính đáng nhớ</div>
                    <ul class="highlights-list">
                        <?php foreach ($book['highlights'] as $hl): ?>
                        <li><?php echo htmlspecialchars($hl); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php echo $renderedContent; ?>
            </div>

            <?php if ($prevBook || $nextBook): ?>
            <nav class="reader-nav" aria-label="Điều hướng sách">
                <?php if ($prevBook): ?>
                <a href="<?php echo htmlspecialchars($base . '/ebook/' . rawurlencode($prevBook['slug'])); ?>" class="reader-nav-link prev">
                    <span class="reader-nav-label">← Cuốn trước</span>
                    <span class="reader-nav-title"><?php echo htmlspecialchars($prevBook['title']); ?></span>
                </a>
                <?php else: ?>
                <div></div>
                <?php endif; ?>

                <?php if ($nextBook): ?>
                <a href="<?php echo htmlspecialchars($base . '/ebook/' . rawurlencode($nextBook['slug'])); ?>" class="reader-nav-link next">
                    <span class="reader-nav-label">Cuốn tiếp theo →</span>
                    <span class="reader-nav-title"><?php echo htmlspecialchars($nextBook['title']); ?></span>
                </a>
                <?php else: ?>
                <div></div>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </article>
    </main>
