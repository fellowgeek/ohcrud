<?php
namespace app\components;

// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Example component for a CMS page: [[MyComponent|name=Ada]]
class MyComponent extends \app\components\Component {

    // Escape the supplied value before inserting it into trusted component HTML.
    public function output($parameters = []) {
        $name = $parameters['name'] ?? 'developer';
        $this->content->html = '<p>Hello, ' . $this->escapeHTML($name) . '!</p>';
    }
}
