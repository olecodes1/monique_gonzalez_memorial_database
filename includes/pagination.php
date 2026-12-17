<?php
/**
 * includes/pagination.php
 *
 * Simple pagination helper.
 */

/**
 * Calculate pagination meta-data.
 *
 * @param int $totalRows  Total result count
 * @param int $page       Current page (1-based)
 * @param int $perPage    Rows per page
 * @return array {total, page, per_page, total_pages, offset, has_prev, has_next}
 */
function mg_paginate(int $totalRows, int $page = 1, int $perPage = 25): array
{
    $page       = max(1, $page);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    return [
        'total'       => $totalRows,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'offset'      => $offset,
        'has_prev'    => $page > 1,
        'has_next'    => $page < $totalPages,
    ];
}

/**
 * Render Bootstrap 5 pagination links.
 *
 * @param array  $paging   Return value of mg_paginate()
 * @param string $baseUrl  URL without page param, e.g. 'members.php?search=foo&'
 * @param string $param    Query param name (default 'page')
 * @return string HTML
 */
function mg_pagination_html(array $paging, string $baseUrl, string $param = 'page'): string
{
    if ($paging['total_pages'] <= 1) return '';

    $html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm justify-content-center mb-0">';

    // Previous
    if ($paging['has_prev']) {
        $prev = $paging['page'] - 1;
        $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($baseUrl . $param . '=' . $prev) . '">&laquo; Prev</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Prev</span></li>';
    }

    // Page numbers (window of 5)
    $start = max(1, $paging['page'] - 2);
    $end   = min($paging['total_pages'], $paging['page'] + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($baseUrl . $param . '=1') . '">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = ($i === $paging['page']) ? ' active' : '';
        $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="'
            . htmlspecialchars($baseUrl . $param . '=' . $i) . '">' . $i . '</a></li>';
    }

    if ($end < $paging['total_pages']) {
        if ($end < $paging['total_pages'] - 1) $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($baseUrl . $param . '=' . $paging['total_pages']) . '">' . $paging['total_pages'] . '</a></li>';
    }

    // Next
    if ($paging['has_next']) {
        $next = $paging['page'] + 1;
        $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($baseUrl . $param . '=' . $next) . '">Next &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}
