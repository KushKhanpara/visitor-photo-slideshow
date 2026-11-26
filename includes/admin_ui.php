<?php
declare(strict_types=1);

function photo_state_badge(array $p): string
{
    if ($p['status'] === 'removal_requested') return '<span class="badge text-bg-warning">Removal requested</span>';
    if ($p['consent_status'] === 'granted')   return '<span class="badge text-bg-success">On screen</span>';
    return '<span class="badge text-bg-secondary">Consent withdrawn</span>';
}

/** Responsive grid of photos with admin actions. Each row needs: token, name (visitor), visitor_id, consent_status, status, created_at, consent_at. */
function admin_photo_grid(array $photos, string $returnTo): void
{
    if (!$photos) {
        echo '<div class="empty-state"><div class="emoji" aria-hidden="true">🖼️</div><p class="mb-0">No photos match.</p></div>';
        return;
    }
    echo '<div class="row g-3">';
    foreach ($photos as $p) {
        $img = e(url('api/image.php?t=' . $p['token'] . '&thumb=1'));
        echo '<div class="col-6 col-md-4 col-xl-3"><div class="photo-card"><img class="thumb" loading="lazy" src="' . $img . '" alt="Photo by ' . e($p['name']) . '">';
        echo '<div class="body">' . photo_state_badge($p);
        echo '<div class="small"><a href="' . e(url('admin/visitor_view.php?id=' . (int)$p['visitor_id'])) . '">' . e($p['name']) . '</a></div>';
        echo '<div class="small text-muted">Uploaded ' . e(date('d M Y H:i', strtotime($p['created_at']))) . '<br>Consent: '
           . ($p['consent_status'] === 'granted' ? 'granted ' . e($p['consent_at'] ? date('d M Y H:i', strtotime($p['consent_at'])) : '') : 'withdrawn') . '</div>';
        echo '<div class="d-flex flex-wrap gap-1 mt-auto table-actions">';
        if ($p['consent_status'] === 'granted' && $p['status'] === 'active') {
            echo admin_action_form('withdraw_consent', ['token' => $p['token']], $returnTo, 'Withdraw consent', 'btn-outline-secondary', 'Hide this photo from the public slideshow?');
        }
        echo admin_action_form('delete_photo', ['token' => $p['token']], $returnTo, 'Delete', 'btn-outline-danger', 'Permanently delete this photo? This cannot be undone.');
        echo '</div></div></div></div>';
    }
    echo '</div>';
}

function admin_action_form(string $action, array $fields, string $returnTo, string $label, string $btnClass, string $confirm): string
{
    $h = '<form method="post" action="' . e(url('admin/action.php')) . '" data-confirm="' . e($confirm) . '">'
       . '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'
       . '<input type="hidden" name="action" value="' . e($action) . '">'
       . '<input type="hidden" name="return" value="' . e($returnTo) . '">';
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
    return $h . '<button class="btn btn-sm ' . e($btnClass) . '" type="submit">' . e($label) . '</button></form>';
}

function pager(array $pg, string $base): void
{
    if ($pg['pages'] <= 1) return;
    $sep = str_contains($base, '?') ? '&' : '?';
    echo '<nav aria-label="Pagination" class="mt-3"><ul class="pagination pagination-sm flex-wrap">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        echo '<li class="page-item' . ($i === $pg['page'] ? ' active' : '') . '"><a class="page-link" href="' . e(url($base . $sep . 'page=' . $i)) . '">' . $i . '</a></li>';
    }
    echo '</ul></nav>';
}
