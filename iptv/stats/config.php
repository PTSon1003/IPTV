<?php
declare(strict_types=1);

/*
 * PCRTV Client Statistics - PHP + JSON, no database.
 * Set a strong ADMIN_PASSWORD before publishing.
 */
const ADMIN_USERNAME = 'admin';
const ADMIN_PASSWORD = 'pass';

const ONLINE_SECONDS = 60;
const DATA_DIR = __DIR__ . '/data';
const SESSIONS_FILE = DATA_DIR . '/sessions.json';
const EVENTS_FILE = DATA_DIR . '/events.jsonl';
const CLIENTS_FILE = DATA_DIR . '/clients.json';
const MAX_LOG_BYTES = 5_000_000;
const DASHBOARD_REFRESH_SECONDS = 10;
