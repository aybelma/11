<?php
/**
 * flash.php — Messages flash (one-shot) en session
 */

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $msgs = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $msgs;
}

function flash_render(): string
{
    $msgs = flash_pull();
    if (empty($msgs)) {
        return '';
    }
    $html = '<div class="flash-stack">';
    foreach ($msgs as $m) {
        $type = e($m['type']);
        $html .= '<div class="flash flash-' . $type . '">' . e($m['message']) . '</div>';
    }
    $html .= '</div>';
    return $html;
}
