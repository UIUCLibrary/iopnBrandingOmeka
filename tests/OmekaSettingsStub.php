<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace Omeka\Settings;

/**
 * In-memory stand-in for Omeka's settings storage, for the tests.
 */
class Settings
{
    /** @var array */
    public $values = [];

    public function get($id, $default = null)
    {
        return $this->values[$id] ?? $default;
    }

    public function set($id, $value)
    {
        $this->values[$id] = $value;
    }

    public function delete($id)
    {
        unset($this->values[$id]);
    }
}
