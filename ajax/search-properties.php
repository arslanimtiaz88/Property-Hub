<?php
/**
 * ajax/search-properties.php
 * Returns an HTML fragment (property grid + pagination) for the given GET filters.
 * Called by assets/js/script.js on filter change / pagination clicks.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/property-filter.php';

include __DIR__ . '/../includes/property-results.php';
