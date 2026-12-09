<?php

use App\Support\Cms;

if (! function_exists('cms')) {
    function cms(string $key): string
    {
        return Cms::t($key);
    }
}
if (! function_exists('cms_md')) {
    function cms_md(string $key): \Illuminate\Support\HtmlString
    {
        return Cms::md($key);
    }
}
if (! function_exists('cms_lines')) {
    function cms_lines(string $key): array
    {
        return Cms::lines($key);
    }
}
if (! function_exists('cms_img')) {
    function cms_img(string $key): ?string
    {
        return Cms::image($key);
    }
}
