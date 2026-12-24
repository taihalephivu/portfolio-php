    <main class="view-library" id="view-library">
        <div class="container">
            <h1 class="sr-only">Tủ Sách &amp; Ghi Chép Đọc Sách — hungtech</h1>

            <!-- Controls Toolbar -->
            <section class="toolbar" aria-label="Bộ lọc và tìm kiếm">
                <div class="toolbar-top">
                    <div class="status-tabs" id="status-tabs" role="tablist">
                        <button type="button" class="tab-btn active" data-status="all" role="tab" aria-selected="true">Tất cả</button>
                        <button type="button" class="tab-btn" data-status="reading" role="tab" aria-selected="false">Đang đọc</button>
                        <button type="button" class="tab-btn" data-status="finished" role="tab" aria-selected="false">Đã đọc</button>
                        <button type="button" class="tab-btn" data-status="want" role="tab" aria-selected="false">Muốn đọc</button>
                    </div>

                    <div class="toolbar-actions">
                        <div class="search-wrap">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="search" id="search-input" class="search-input" placeholder="Tìm tên sách, tác giả..." autocomplete="off">
                        </div>

                        <div class="view-switch" role="group" aria-label="Chế độ hiển thị">
                            <button type="button" class="view-btn active" id="view-grid-btn" title="Dạng kệ sách" aria-label="Dạng kệ sách">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            </button>
                            <button type="button" class="view-btn" id="view-list-btn" title="Dạng bảng danh sách" aria-label="Dạng bảng danh sách">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (!empty($categories)): ?>
                <div class="category-row" id="category-row" aria-label="Lọc theo thể loại">
                    <button type="button" class="cat-chip active" data-cat="all">Tất cả thể loại</button>
                    <?php foreach ($categories as $cat): ?>
                    <button type="button" class="cat-chip" data-cat="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <?php if (empty($books)): ?>
            <div class="empty-state" id="shelf-empty-initial">
                <p class="empty-title" style="margin-bottom: 0;">Tủ sách hiện chưa có bài viết nào được đăng.</p>
            </div>
            <?php else: ?>
            <!-- Gallery / Shelf Grid (Server-Side Rendered for SEO) -->
            <section class="books-grid" id="books-grid" aria-live="polite">
                <?php foreach ($books as $b):
                    $bUrl   = $base . '/ebook/' . rawurlencode($b['slug']);
                    $bTone  = EbookController::toneClass($b['cover_tone'] ?? 'sand');
                    $bCover = EbookController::coverUrlForBook($b, $base);
                    $bSt    = $b['status'] ?? 'finished';
                    $bStLbl = EbookController::STATUS_LABELS[$bSt] ?? $bSt;
                    $bCat   = trim((string)($b['category'] ?? ''));
                    $bRate  = (int)($b['rating'] ?? 0);
                    $searchBlob = mb_strtolower(($b['title'] ?? '') . ' ' . ($b['author'] ?? '') . ' ' . $bCat . ' ' . ($b['summary'] ?? ''), 'UTF-8');
                ?>
                <a href="<?php echo htmlspecialchars($bUrl); ?>"
                   class="book-card"
                   data-book-item
                   data-status="<?php echo htmlspecialchars($bSt); ?>"
                   data-category="<?php echo htmlspecialchars($bCat); ?>"
                   data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                    <?php if ($bCover !== ''): ?>
                    <div class="book-cover has-image">
                        <img src="<?php echo htmlspecialchars($bCover); ?>"
                             alt="<?php echo htmlspecialchars($b['title']); ?>"
                             loading="lazy"
                             decoding="async">
                    </div>
                    <?php else: ?>
                    <div class="book-cover <?php echo htmlspecialchars($bTone); ?>">
                        <div class="book-cover-top">
                            <span><?php echo htmlspecialchars($bCat ?: 'Sách'); ?></span>
                        </div>
                        <div class="book-cover-title"><?php echo htmlspecialchars($b['title']); ?></div>
                        <div class="book-cover-author"><?php echo htmlspecialchars($b['author'] ?? ''); ?></div>
                    </div>
                    <?php endif; ?>

                    <div class="book-meta-row">
                        <span class="status-pill <?php echo htmlspecialchars($bSt); ?>"><?php echo htmlspecialchars($bStLbl); ?></span>
                        <?php echo EbookController::renderStarsHtml($bRate); ?>
                    </div>
                    <h2 class="book-title"><?php echo htmlspecialchars($b['title']); ?></h2>
                    <div class="book-author"><?php echo htmlspecialchars($b['author'] ?? ''); ?></div>
                    <?php if (!empty($b['summary'])): ?>
                    <p class="book-summary"><?php echo htmlspecialchars($b['summary']); ?></p>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </section>

            <!-- Table / List View (Server-Side Rendered) -->
            <section class="books-table-wrap" id="books-table-wrap" hidden>
                <table class="books-table">
                    <thead>
                        <tr>
                            <th>Tên sách</th>
                            <th>Tác giả</th>
                            <th>Thể loại</th>
                            <th>Trạng thái</th>
                            <th>Đánh giá</th>
                            <th class="col-date">Cập nhật</th>
                        </tr>
                    </thead>
                    <tbody id="books-table-body">
                        <?php foreach ($books as $b):
                            $bUrl   = $base . '/ebook/' . rawurlencode($b['slug']);
                            $bTone  = EbookController::toneClass($b['cover_tone'] ?? 'sand');
                            $bCover = EbookController::coverUrlForBook($b, $base);
                            $bSt    = $b['status'] ?? 'finished';
                            $bStLbl = EbookController::STATUS_LABELS[$bSt] ?? $bSt;
                            $bCat   = trim((string)($b['category'] ?? ''));
                            $bRate  = (int)($b['rating'] ?? 0);
                            $searchBlob = mb_strtolower(($b['title'] ?? '') . ' ' . ($b['author'] ?? '') . ' ' . $bCat . ' ' . ($b['summary'] ?? ''), 'UTF-8');
                        ?>
                        <tr data-book-row
                            data-href="<?php echo htmlspecialchars($bUrl); ?>"
                            data-status="<?php echo htmlspecialchars($bSt); ?>"
                            data-category="<?php echo htmlspecialchars($bCat); ?>"
                            data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                            <td class="col-title">
                                <a href="<?php echo htmlspecialchars($bUrl); ?>" class="tbl-title">
                                    <?php if ($bCover !== ''): ?>
                                    <img src="<?php echo htmlspecialchars($bCover); ?>" alt="" class="tbl-cover-thumb" loading="lazy" decoding="async">
                                    <?php else: ?>
                                    <span class="tbl-swatch <?php echo htmlspecialchars($bTone); ?>"></span>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($b['title']); ?></span>
                                </a>
                            </td>
                            <td class="tbl-muted col-author"><?php echo htmlspecialchars($b['author'] ?? ''); ?></td>
                            <td class="col-cat"><span class="tbl-cat"><?php echo htmlspecialchars($bCat ?: '—'); ?></span></td>
                            <td class="col-status"><span class="status-pill <?php echo htmlspecialchars($bSt); ?>"><?php echo htmlspecialchars($bStLbl); ?></span></td>
                            <td class="col-rating"><?php echo EbookController::renderStarsHtml($bRate); ?></td>
                            <td class="tbl-muted col-date"><?php echo EbookController::formatViDate($b['finished_date'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <!-- Empty Filter State -->
            <div class="empty-state" id="empty-state" hidden>
                <p class="empty-title">Không tìm thấy cuốn sách nào phù hợp.</p>
                <button type="button" class="btn-reset" id="reset-filters-btn">Xóa bộ lọc</button>
            </div>
            <?php endif; ?>
        </div>
    </main>
