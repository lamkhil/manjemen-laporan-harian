<?php

namespace App\Services;

use RuntimeException;

/**
 * API Portal Sipeba belum dikonfigurasi atau tidak dapat dihubungi (→ 503 ke browser).
 */
class SipebaPortalUnavailable extends RuntimeException {}
