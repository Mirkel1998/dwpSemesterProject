<?php

// Template helper used by the page markup; moves into a view class in the views phase.
function e(?string $value): string
{
    // Escape dynamic values before placing them in HTML text or attributes.
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
